<?php

namespace App\Providers;

use App\Auth\AdminUserProvider;
use App\Database\OracleQueryGrammar;
use App\Database\OracleSchemaGrammar;
use App\Models\Tmcontr;
use App\Models\Trchartacct;
use App\Models\Trorg;
use App\Models\Vororg;
use App\Models\Vpon;
use App\Repositories\TmcontrRepository;
use App\Repositories\TrchartacctRepository;
use App\Repositories\TrorgRepository;
use App\Repositories\VororgRepository;
use App\Repositories\VponRepository;
use Illuminate\Database\Events\ConnectionEstablished;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Yajra\Oci8\Oci8Connection;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void {}

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Auth::provider('tmgajiadm', fn ($app, array $config) => new AdminUserProvider($app['hash'], $config['model']));

        Event::listen(function (ConnectionEstablished $event): void {
            if ($event->connection instanceof Oci8Connection) {
                $event->connection->setSchemaGrammar(new OracleSchemaGrammar($event->connection));
                $event->connection->setQueryGrammar(new OracleQueryGrammar($event->connection));
            }
        });

        // Oracle di server dipakai bersama: blokir migrate:fresh, db:wipe, dan sejenisnya.

        DB::prohibitDestructiveCommands(

            config('database.default') === 'oracle'

                && ! in_array(config('database.connections.oracle.host'), ['127.0.0.1', 'localhost'], true)

        );


        foreach (['saved', 'deleted'] as $event) {
            Tmcontr::$event(fn (Tmcontr $m) => TmcontrRepository::flushCache($m->c_org_contr));
            Vororg::$event(fn () => VororgRepository::flushCache());
            Trchartacct::$event(fn () => TrchartacctRepository::flushCache());
            Vpon::$event(fn () => VponRepository::flushCache());
            Trorg::$event(fn () => TrorgRepository::flushCache());
        }
    }
}
