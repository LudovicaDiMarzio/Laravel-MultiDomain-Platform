<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web:[ 
        __DIR__.'/../routes/web.php',
        __DIR__.'/../routes/studyroom.php',
        __DIR__.'/../routes/rentroom.php',
        // QUI AGGIUNGI IL NOME DELLA ROTTA DEL TUO MODULO (IL FILE CREATO DENTRO LA CARTELLA routes)
        ],
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
      // 1. Definisci gli alias
        $middleware->alias([
            'banned' => \App\Http\Middleware\CheckBanned::class,
        ]);

        // 2. Definisci il redirect per i non loggati (tutto dentro lo stesso blocco!)
        $middleware->redirectGuestsTo(function (Request $request) {
            if($request->is('studyroom/*')) {return route('studyroom.login');}

            // RENTROOM: gli ospiti che aprono una pagina protetta del modulo vanno al suo login.
            if($request->is('rentroom/*')) {return route('rentroom.login');}

            return route('login');
        });

        // RENTROOM: dove mandare chi è GIÀ loggato e apre una pagina "per ospiti" (es. il login).
        // Laravel, di base, lo manda alla rotta "dashboard" (la home della piattaforma, "/").
        // Qui RentRoom torna alla propria home; per gli altri moduli resta lo stesso comportamento.
        $middleware->redirectUsersTo(function (Request $request) {
            if($request->is('rentroom/*')) {return route('rentroom.home');}

            return \Illuminate\Support\Facades\Route::has('dashboard')
                ? route('dashboard')
                : '/';
        });

        // RENTROOM: sessione separata per modulo (cookie dedicato).
        // Va in testa al gruppo "web" perché deve girare prima di StartSession.
        // L'elenco dei moduli da separare è dentro la classe (costante MODULI).
        $middleware->web(prepend: [
            \App\Http\Middleware\SessionePerModulo::class,
        ]);
    })
   
    ->withExceptions(function (Exceptions $exceptions): void {
        // CATTURA L'ERRORE 405 (Method Not Allowed)
        $exceptions->render(function (MethodNotAllowedHttpException $e, Request $request) {
            if (! $request->expectsJson()) {
                
                // Se la rotta rifiutata apparteneva al modulo StudyRoom
                if ($request->is('studyroom*')) {
                    // Tenta di tornare indietro se esiste un referrer valido, 
                    // altrimenti rimandalo espressamente alla Home di StudyRoom
                    return redirect()->back()->getTargetUrl() !== url('/')
                        ? redirect()->back()
                        : redirect()->route('studyroom.home');
                }
                // Se la rotta rifiutata apparteneva al modulo RentRoom
                if ($request->is('rentroom*')) {
                    // Tenta di tornare indietro se esiste un referrer valido, 
                    // altrimenti rimandalo espressamente alla Home di RentRoom
                    return redirect()->back()->getTargetUrl() !== url('/')
                        ? redirect()->back()
                        : redirect()->route('rentroom.home');
                }

                // Fallback di default per il resto della piattaforma
                return redirect('/');
            }
        });

        // 2. GESTIONE ERRORE 404 PER STUDYROOM
        $exceptions->render(function (NotFoundHttpException $e, Request $request) {
            if (! $request->expectsJson()) {
                // Se si trova dentro il modulo StudyRoom
                if ($request->is('studyroom*')) {
                    // Restituisce una vista Blade personalizzata per StudyRoom con il codice HTTP 404
                    return redirect()->back()->getTargetUrl() !== url('/')
                        ? redirect()->back()
                        : redirect()->route('studyroom.home');
                }
                // Se si trova dentro il modulo RentRoom
                if ($request->is('rentroom*')) {
                    
                    return redirect()->back()->getTargetUrl() !== url('/')
                        ? redirect()->back()
                        : redirect()->route('rentroom.home');
                }
            }
        });

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*'),
        );
    })->create();

    // AGGIUNGI LA GESTIONE PER IL TUO MODULO