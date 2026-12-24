<?php

declare(strict_types=1);

use App\Application\Services\FlashService;
use App\Core\Security\CsrfTokenManager;
use App\Core\Session\Session;
use App\Domain\Audit\Observers\AuditObserver;
use App\Domain\Audit\Services\AuditLogService;
use App\Domain\Auth\Repositories\EloquentUserRepository;
use App\Domain\Auth\Repositories\UserRepositoryInterface;
use App\Domain\Auth\Services\AuthorizationService;
use App\Domain\Auth\Services\AuthService;
use App\Domain\Checkin\Jobs\ProcessarRelatoriosBordoJob;
use App\Domain\Checkin\Repositories\AlertaOperacionalRepositoryInterface;
use App\Domain\Checkin\Repositories\AuditoriaCheckinRepositoryInterface;
use App\Domain\Checkin\Repositories\EloquentAlertaOperacionalRepository;
use App\Domain\Checkin\Repositories\EloquentAuditoriaCheckinRepository;
use App\Domain\Checkin\Repositories\EloquentRelatorioBordoRepository;
use App\Domain\Checkin\Repositories\RelatorioBordoRepositoryInterface;
use App\Domain\Checkin\Services\AlertaOperacionalService;
use App\Domain\Checkin\Services\AuditoriaCheckinService;
use App\Domain\Checkin\Services\InamarSubmissionService;
use App\Domain\Checkin\Services\ManifestoBordoService;
use App\Domain\Checkin\Services\RelatorioBordoService;
use App\Domain\Integrations\Services\PortalVendasWebhookService;
use App\Domain\Navios\Repositories\EloquentNavioRepository;
use App\Domain\Navios\Repositories\NavioRepositoryInterface;
use App\Domain\Navios\Services\NavioService;
use App\Domain\Notifications\Drivers\EmailDriver;
use App\Domain\Notifications\Drivers\SmsDriver;
use App\Domain\Notifications\Drivers\WhatsAppDriver;
use App\Domain\Notifications\Jobs\SendNotificationJob;
use App\Domain\Notifications\Services\NotificationService;
use App\Domain\Notifications\Services\NotificationTemplateService;
use App\Domain\Passageiros\Repositories\BagagemRepositoryInterface;
use App\Domain\Passageiros\Repositories\DocumentoPaxRepositoryInterface;
use App\Domain\Passageiros\Repositories\EloquentBagagemRepository;
use App\Domain\Passageiros\Repositories\EloquentDocumentoPaxRepository;
use App\Domain\Passageiros\Repositories\EloquentNecessidadeEspecialRepository;
use App\Domain\Passageiros\Repositories\EloquentPassageiroRepository;
use App\Domain\Passageiros\Repositories\EloquentPassagemRepository;
use App\Domain\Passageiros\Repositories\EloquentReservaRepository;
use App\Domain\Passageiros\Repositories\NecessidadeEspecialRepositoryInterface;
use App\Domain\Passageiros\Repositories\PassageiroRepositoryInterface;
use App\Domain\Passageiros\Repositories\PassagemRepositoryInterface;
use App\Domain\Passageiros\Repositories\ReservaRepositoryInterface;
use App\Domain\Passageiros\Services\BagagemService;
use App\Domain\Passageiros\Services\CheckinPassageiroService;
use App\Domain\Passageiros\Services\PassageiroService;
use App\Domain\Passageiros\Services\PassagemService;
use App\Domain\Passageiros\Services\ReservaService;
use App\Domain\Portos\Repositories\EloquentPortoRepository;
use App\Domain\Portos\Repositories\PortoRepositoryInterface;
use App\Domain\TripulacaoMinima\Repositories\EloquentTripulacaoMinimaRepository;
use App\Domain\TripulacaoMinima\Repositories\TripulacaoMinimaRepositoryInterface;
use App\Domain\TripulacaoMinima\Services\TripulacaoMinimaService;
use App\Domain\Viagens\Repositories\EloquentViagemRepository;
use App\Domain\Viagens\Repositories\ViagemRepositoryInterface;
use App\Domain\Viagens\Services\ViagemService;
use App\Http\Controllers\Admin\ManifestoBordoController;
use App\Http\Controllers\Admin\RelatorioBordoController;
use App\Http\Middleware\AuthMiddleware;
use App\Http\Middleware\AuthorizeMiddleware;
use App\Http\Middleware\GuestMiddleware;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\ThrottleRequests;
use App\Http\Middleware\VerifyCsrfToken;
use App\Infrastructure\Persistence\Eloquent\Auth\User as EloquentUser;
use App\Infrastructure\Persistence\Eloquent\Checkin\AlertaOperacional;
use App\Infrastructure\Persistence\Eloquent\Checkin\RelatorioBordo;
use App\Infrastructure\Persistence\Eloquent\Navios\Navio;
use App\Infrastructure\Persistence\Eloquent\Navios\RequisitoTripulacaoMinima;
use App\Infrastructure\Persistence\Eloquent\Navios\TripulacaoEmbarcada;
use App\Infrastructure\Persistence\Eloquent\Navios\Viagem as EloquentViagem;
use App\Infrastructure\Persistence\Eloquent\Passageiros\Bagagem;
use App\Infrastructure\Persistence\Eloquent\Passageiros\DocumentoPax;
use App\Infrastructure\Persistence\Eloquent\Passageiros\Passageiro;
use App\Infrastructure\Persistence\Eloquent\Passageiros\Passagem;
use App\Infrastructure\Persistence\Eloquent\Passageiros\Reserva;
use App\Support\Facades\Route;
use Dotenv\Dotenv;
use Illuminate\Cache\CacheManager;
use Illuminate\Config\Repository as ConfigRepository;
use Illuminate\Container\Container;
use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Events\Dispatcher;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Http\Request;
use Illuminate\Queue\QueueServiceProvider;
use Illuminate\Routing\CallableDispatcher;
use Illuminate\Routing\Contracts\CallableDispatcher as CallableDispatcherContract;
use Illuminate\Routing\ControllerDispatcher;
use Illuminate\Routing\RouteCollectionInterface;
use Illuminate\Routing\Router;
use Illuminate\Routing\UrlGenerator;
use Illuminate\Support\Facades\Facade;
use Illuminate\Translation\FileLoader;
use Illuminate\Translation\Translator;
use Illuminate\Validation\DatabasePresenceVerifier;
use Illuminate\Validation\Factory as ValidationFactory;
use Nyholm\Psr7\Factory\Psr17Factory;
use Spatie\Permission\PermissionServiceProvider;
use Symfony\Bridge\PsrHttpMessage\Factory\PsrHttpFactory;
use Whoops\Handler\PrettyPageHandler;
use Whoops\Run;

require __DIR__.'/../vendor/autoload.php';

// Carrega variáveis de ambiente
$dotenv = Dotenv::createImmutable(__DIR__.'/..');
$dotenv->load();

// Whoops Error Handler
if (env('APP_DEBUG', true)) {
    $whoops = new Run;
    $whoops->pushHandler(new PrettyPageHandler);
    $whoops->register();
}

$container = new Container;
$GLOBALS['container'] = $container;
Container::setInstance($container);
Facade::clearResolvedInstances();
Facade::setFacadeApplication($container);

// Config
$configPath = __DIR__.'/../config';
$configFiles = glob($configPath.'/*.php') ?: [];
$configData = [];

foreach ($configFiles as $file) {
    $name = basename($file, '.php');
    $configData[$name] = require $file;
}

$config = new ConfigRepository($configData);
$container->instance('config', $config);

// Register Service Providers (after config is bound)
(new QueueServiceProvider($container))->register();
(new PermissionServiceProvider($container))->register();

// Eventos
$events = new Dispatcher($container);
$container->instance('events', $events);

// Filesystem
$filesystem = new Filesystem;
$container->instance('files', $filesystem);

// Cache (array por omissão; file para throttle persistente entre pedidos)
$cacheManager = new CacheManager($container);
$container->instance('cache', $cacheManager);
$container->singleton(CacheManager::class, fn () => $cacheManager);

// Validation (Illuminate\Validation without Laravel framework)
$translationLoader = new FileLoader(
    $filesystem,
    [__DIR__.'/../vendor/illuminate/translation/lang', __DIR__.'/../lang'],
);
$translator = new Translator($translationLoader, 'pt-AO');
$translator->setFallback('en');
$validationFactory = new ValidationFactory($translator, $container);
$container->instance('validator', $validationFactory);

// Request::validate() macro — provided by Laravel's ValidatesRequests trait (not available here)
Request::macro('validate', function (array $rules, array $messages = [], array $attributes = []) use ($validationFactory) {
    /** @var Request $this */
    return $validationFactory->make($this->all(), $rules, $messages, $attributes)->validate();
});

// Database / Eloquent
$capsule = new Capsule($container);

$defaultConnection = $config->get('database.default') ?: env('DB_CONNECTION', 'mysql');
$dbConfig = $config->get("database.connections.{$defaultConnection}");

if (empty($dbConfig) && $defaultConnection !== 'mysql') {
    $defaultConnection = 'mysql';
    $dbConfig = $config->get('database.connections.mysql');
}

if (empty($dbConfig)) {
    throw new RuntimeException("Erro fatal: Configuração de base de dados para '{$defaultConnection}' não foi encontrada no arquivo config/database.php.");
}

$capsule->addConnection($dbConfig);
$capsule->setEventDispatcher($events);
$capsule->setAsGlobal();
$capsule->bootEloquent();

Model::setConnectionResolver($capsule->getDatabaseManager());

$container->instance('db', $capsule->getDatabaseManager());
$container->instance(Capsule::class, $capsule);

// Presence verifier for exists:/unique: validation rules
$validationFactory->setPresenceVerifier(
    new DatabasePresenceVerifier($capsule->getDatabaseManager()),
);

// Repositories & Services
$container->singleton(Session::class, function () {
    return new Session;
});

$container->singleton(CsrfTokenManager::class, function ($container) {
    return new CsrfTokenManager($container->make(Session::class));
});

$container->singleton(AuthorizationService::class, function () {
    return new AuthorizationService;
});

$container->singleton(PortoRepositoryInterface::class, function () {
    return new EloquentPortoRepository;
});

$container->singleton(NavioRepositoryInterface::class, function () {
    return new EloquentNavioRepository;
});

$container->singleton(ViagemRepositoryInterface::class, function () {
    return new EloquentViagemRepository;
});

$container->singleton(TripulacaoMinimaRepositoryInterface::class, function () {
    return new EloquentTripulacaoMinimaRepository;
});

$container->singleton(PassageiroRepositoryInterface::class, function () {
    return new EloquentPassageiroRepository;
});

$container->singleton(DocumentoPaxRepositoryInterface::class, function () {
    return new EloquentDocumentoPaxRepository;
});

$container->singleton(ReservaRepositoryInterface::class, function () {
    return new EloquentReservaRepository;
});

$container->singleton(PassagemRepositoryInterface::class, function () {
    return new EloquentPassagemRepository;
});

$container->singleton(BagagemRepositoryInterface::class, function () {
    return new EloquentBagagemRepository;
});

$container->singleton(NecessidadeEspecialRepositoryInterface::class, function () {
    return new EloquentNecessidadeEspecialRepository;
});

$container->singleton(UserRepositoryInterface::class, function () {
    return new EloquentUserRepository;
});

$container->singleton(AuditoriaCheckinRepositoryInterface::class, function () {
    return new EloquentAuditoriaCheckinRepository;
});

$container->singleton(RelatorioBordoRepositoryInterface::class, function () {
    return new EloquentRelatorioBordoRepository;
});

$container->singleton(AlertaOperacionalRepositoryInterface::class, function () {
    return new EloquentAlertaOperacionalRepository;
});

// Domain Services
$container->singleton(PassageiroService::class, function ($container) {
    return new PassageiroService(
        $container->make(PassageiroRepositoryInterface::class),
        $container->make(DocumentoPaxRepositoryInterface::class),
    );
});

$container->singleton(ReservaService::class, function ($container) {
    return new ReservaService(
        $container->make(ReservaRepositoryInterface::class),
        $container->make(PassageiroRepositoryInterface::class),
    );
});

$container->singleton(PassagemService::class, function ($container) {
    return new PassagemService(
        $container->make(PassagemRepositoryInterface::class),
        $container->make(ReservaRepositoryInterface::class),
        $container->make(DocumentoPaxRepositoryInterface::class),
    );
});

$container->singleton(BagagemService::class, function ($container) {
    return new BagagemService(
        $container->make(BagagemRepositoryInterface::class),
        $container->make(PassagemRepositoryInterface::class),
    );
});

$container->singleton(AuditoriaCheckinService::class, function ($container) {
    return new AuditoriaCheckinService(
        $container->make(AuditoriaCheckinRepositoryInterface::class),
    );
});

$container->singleton(CheckinPassageiroService::class, function ($container) {
    return new CheckinPassageiroService(
        $container->make(PassagemRepositoryInterface::class),
        $container->make(DocumentoPaxRepositoryInterface::class),
        $container->make(BagagemRepositoryInterface::class),
        $container->make(ReservaRepositoryInterface::class),
        $container->make(AuditoriaCheckinRepositoryInterface::class),
    );
});

$container->singleton(ManifestoBordoService::class, function ($container) {
    return new ManifestoBordoService(
        $container->make(ViagemRepositoryInterface::class),
    );
});

$container->singleton(InamarSubmissionService::class, function ($container) {
    return new InamarSubmissionService(
        $container->make('config')->get('inamar', []),
    );
});

$container->singleton(RelatorioBordoService::class, function ($container) {
    return new RelatorioBordoService(
        $container->make(RelatorioBordoRepositoryInterface::class),
        $container->make(ManifestoBordoService::class),
        $container->make(InamarSubmissionService::class),
        (string) $container->make('config')->get('inamar.assinatura_secret', 'secil-inamar-dev-secret-2026'),
    );
});

$container->singleton(AlertaOperacionalService::class, function ($container) {
    return new AlertaOperacionalService(
        $container->make(AlertaOperacionalRepositoryInterface::class),
    );
});

$container->singleton(ProcessarRelatoriosBordoJob::class, function ($container) {
    return new ProcessarRelatoriosBordoJob(
        $container->make(RelatorioBordoRepositoryInterface::class),
        $container->make(RelatorioBordoService::class),
        $container->make(AlertaOperacionalService::class),
        $container->make('config')->get('inamar', []),
    );
});

$container->singleton(RelatorioBordoController::class, function ($container) {
    return new RelatorioBordoController(
        $container->make(ManifestoBordoController::class),
        $container->make(ProcessarRelatoriosBordoJob::class),
        (string) $container->make('config')->get('inamar.assinatura_secret', 'secil-inamar-dev-secret-2026'),
    );
});

$container->singleton(NavioService::class, function ($container) {
    return new NavioService(
        $container->make(NavioRepositoryInterface::class),
    );
});

$container->singleton(ViagemService::class, function ($container) {
    return new ViagemService(
        $container->make(ViagemRepositoryInterface::class),
        $container->make(NavioRepositoryInterface::class),
    );
});

$container->singleton(TripulacaoMinimaService::class, function ($container) {
    return new TripulacaoMinimaService(
        $container->make(TripulacaoMinimaRepositoryInterface::class),
        $container->make(NavioRepositoryInterface::class),
        $container->make(ViagemRepositoryInterface::class),
    );
});

$container->singleton(NotificationTemplateService::class, fn () => new NotificationTemplateService);

$container->singleton(NotificationService::class, function ($container) {
    $cfg = $container->make('config')->get('notifications', []);
    $simulacao = (bool) ($cfg['modo_simulacao'] ?? true);

    return new NotificationService(
        $container->make(NotificationTemplateService::class),
        [
            'whatsapp' => new WhatsAppDriver($cfg['whatsapp'] ?? [], $simulacao),
            'sms' => new SmsDriver($cfg['sms'] ?? [], $simulacao),
            'email' => new EmailDriver($cfg['email'] ?? [], $simulacao),
        ],
        $cfg,
    );
});

$container->singleton(SendNotificationJob::class, function ($container) {
    return new SendNotificationJob(
        $container->make(NotificationService::class),
        $container->make('config')->get('notifications', []),
    );
});

$container->singleton(PortalVendasWebhookService::class, function ($container) {
    return new PortalVendasWebhookService(
        $container->make(PassageiroService::class),
        $container->make(DocumentoPaxRepositoryInterface::class),
        $container->make(ReservaService::class),
        $container->make(ReservaRepositoryInterface::class),
        $container->make(PassagemService::class),
        $container->make(PassagemRepositoryInterface::class),
        $container->make(NotificationService::class),
        $container->make('config')->get('portal_vendas', []),
    );
});

$container->singleton(AuthService::class, function ($container) {
    return new AuthService(
        $container->make(UserRepositoryInterface::class)
    );
});

$container->singleton(FlashService::class, function ($container) {
    return new FlashService(
        $container->make(Session::class)
    );
});

$container->singleton(AuditLogService::class, fn () => new AuditLogService);

$container->singleton(SecurityHeaders::class, function ($container) {
    return new SecurityHeaders((array) $container->make('config')->get('security', []));
});

// Auditabilidade de CRUD em models críticos (check-in/out já tem checkin_auditorias).
$auditObserver = new AuditObserver($container->make(AuditLogService::class));
$auditedModels = [
    EloquentUser::class,
    Passageiro::class,
    DocumentoPax::class,
    Reserva::class,
    Passagem::class,
    Bagagem::class,
    Navio::class,
    EloquentViagem::class,
    TripulacaoEmbarcada::class,
    RequisitoTripulacaoMinima::class,
    AlertaOperacional::class,
    RelatorioBordo::class,
];

foreach ($auditedModels as $modelClass) {
    if (! $events->hasListeners('eloquent.created: '.$modelClass)) {
        $modelClass::observe($auditObserver);
    }
}

// Router
$router = new Router($events, $container);
$container->instance('router', $router);

$container->instance(RouteCollectionInterface::class, $router->getRoutes());

$container->singleton(Illuminate\Routing\Contracts\ControllerDispatcher::class, function ($container) {
    return new ControllerDispatcher($container);
});

$container->bind(CallableDispatcherContract::class, function ($container) {
    return new CallableDispatcher($container);
});

$router->aliasMiddleware('auth', AuthMiddleware::class);
$router->aliasMiddleware('guest', GuestMiddleware::class);
$router->aliasMiddleware('csrf', VerifyCsrfToken::class);
$router->aliasMiddleware('authorize', AuthorizeMiddleware::class);
$router->aliasMiddleware('throttle', ThrottleRequests::class);
$router->aliasMiddleware('security', SecurityHeaders::class);

$routes = $router->getRoutes();

$url = new UrlGenerator($routes, new Request);
$container->instance('url', $url);

// PSR-7 / HTTP bridge
$psr17Factory = new Psr17Factory;
$psrHttpFactory = new PsrHttpFactory(
    $psr17Factory,
    $psr17Factory,
    $psr17Factory,
    $psr17Factory
);

$container->instance(PsrHttpFactory::class, $psrHttpFactory);
$container->instance(Psr17Factory::class, $psr17Factory);

if (! class_exists('Route')) {
    class_alias(Route::class, 'Route');
}

// Registrar rotas
if (file_exists(__DIR__.'/../routes/web.php')) {
    require __DIR__.'/../routes/web.php';
}

return $container;
