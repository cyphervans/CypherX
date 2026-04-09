<?php
define('ROOT', dirname(__DIR__));
require ROOT . '/vendor/autoload.php';
$dotenv = Dotenv\Dotenv::createImmutable(ROOT);
$dotenv->load();

$origin = $_SERVER['HTTP_ORIGIN'] ?? '*';
header("Access-Control-Allow-Origin: $origin");
header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');
header('Access-Control-Allow-Credentials: true');
header('Content-Type: application/json');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }

$method = $_SERVER['REQUEST_METHOD'];
$uri    = rtrim(preg_replace('#/+#', '/', parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH)), '/') ?: '/';
$parts  = explode('/', trim($uri, '/'));
$last   = end($parts);
$isUUID = preg_match('/^[0-9a-f-]{36}$/', $last);
$base   = $isUUID ? '/'.implode('/', array_slice($parts, 0, -1)) : $uri;
$parent = count($parts) >= 3 ? $parts[count($parts)-2] : null;
$isNested = $parent && preg_match('/^[0-9a-f-]{36}$/', $parent);

use CypherX\Config\Response;
use CypherX\Controllers\{AuthController,EnquiryController,ProjectController,InvoiceController,BlogController,FileController};

try {
    match(true) {
        $uri==='/api'                                                              => Response::json(['status'=>'CypherX API v1','time'=>date('c')]),
        $uri==='/api/health'                                                       => Response::json(['status'=>'ok','time'=>date('c')]),

        $uri==='/api/auth/register'&&$method==='POST'                             => AuthController::register(),
        $uri==='/api/auth/login'&&$method==='POST'                                => AuthController::login(),
        $uri==='/api/auth/logout'&&$method==='POST'                               => AuthController::logout(),
        $uri==='/api/auth/me'&&$method==='GET'                                    => AuthController::me(),
        $uri==='/api/auth/refresh'&&$method==='POST'                              => AuthController::refresh(),

        $uri==='/api/enquiries'&&$method==='POST'                                 => EnquiryController::store(),
        $uri==='/api/admin/enquiries'&&$method==='GET'                            => EnquiryController::index(),
        $base==='/api/admin/enquiries'&&$isUUID&&$method==='GET'                  => EnquiryController::show($last),
        $base==='/api/admin/enquiries'&&$isUUID&&$method==='PATCH'                => EnquiryController::update($last),

        $uri==='/api/admin/projects'&&$method==='GET'                             => ProjectController::index(),
        $uri==='/api/admin/projects'&&$method==='POST'                            => ProjectController::store(),
        $uri==='/api/portal/projects'&&$method==='GET'                            => ProjectController::index(),
        $base==='/api/admin/projects'&&$isUUID&&$method==='GET'                   => ProjectController::show($last),
        $base==='/api/admin/projects'&&$isUUID&&$method==='PATCH'                 => ProjectController::update($last),
        $base==='/api/portal/projects'&&$isUUID&&$method==='GET'                  => ProjectController::show($last),
        $isNested&&$last==='updates'&&$method==='POST'                            => ProjectController::addUpdate($parent),

        $uri==='/api/admin/invoices'&&$method==='GET'                             => InvoiceController::index(),
        $uri==='/api/admin/invoices'&&$method==='POST'                            => InvoiceController::store(),
        $uri==='/api/portal/invoices'&&$method==='GET'                            => InvoiceController::index(),
        $base==='/api/admin/invoices'&&$isUUID&&$method==='GET'                   => InvoiceController::show($last),
        $base==='/api/admin/invoices'&&$isUUID&&$method==='PATCH'                 => InvoiceController::update($last),
        $base==='/api/portal/invoices'&&$isUUID&&$method==='GET'                  => InvoiceController::show($last),

        $uri==='/api/blog'&&$method==='GET'                                       => BlogController::index(),
        $uri==='/api/admin/blog'&&$method==='GET'                                 => BlogController::adminIndex(),
        $uri==='/api/admin/blog'&&$method==='POST'                                => BlogController::store(),
        count($parts)===3&&$parts[0]==='api'&&$parts[1]==='blog'&&$method==='GET' => BlogController::show($parts[2]),
        $base==='/api/admin/blog'&&$isUUID&&$method==='PATCH'                     => BlogController::update($last),
        $base==='/api/admin/blog'&&$isUUID&&$method==='DELETE'                    => BlogController::destroy($last),

        $uri==='/api/admin/files'&&$method==='GET'                                => FileController::index(),
        $uri==='/api/portal/files'&&$method==='GET'                               => FileController::index(),
        $uri==='/api/admin/files/upload'&&$method==='POST'                        => FileController::upload(),
        $uri==='/api/portal/files/upload'&&$method==='POST'                       => FileController::upload(),
        $base==='/api/files'&&$isUUID&&$method==='GET'                            => FileController::download($last),
        $base==='/api/admin/files'&&$isUUID&&$method==='DELETE'                   => FileController::destroy($last),

        default => Response::error('Route not found',404),
    };
} catch(Throwable $e) {
    $debug=($_ENV['APP_DEBUG']??'false')==='true';
    Response::error($debug?$e->getMessage():'Server error',500,
        $debug?['file'=>$e->getFile(),'line'=>$e->getLine()]:null);
}
