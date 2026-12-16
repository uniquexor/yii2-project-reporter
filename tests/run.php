<?php
    use Uniquexor\Yii2ProjectReporter\Bootstrap;
    use Uniquexor\Yii2ProjectReporter\ReporterController;
    use yii\console\Application;

    require __DIR__ . '/../vendor/autoload.php';
    require __DIR__ . '/../vendor/yiisoft/yii2/Yii.php';

    $app = new Application( [ 'id' => 'reporter-test', 'basePath' => dirname( __DIR__ ) ] );
    ( new Bootstrap() )->bootstrap( $app );
    $controller = $app->createController( 'reporter' )[0];
    if ( !$controller instanceof ReporterController ) {

        throw new RuntimeException( 'Console controller missing.' );
    }

    foreach ( [ 'send', 'test', 'status', 'preview' ] as $action ) {

        if ( !$controller->createAction( $action ) ) {

            throw new RuntimeException( 'Missing action ' . $action );
        }
    }

    $app->controllerMap['reporter'] = 'existing';
    ( new Bootstrap() )->bootstrap( $app );
    if ( $app->controllerMap['reporter'] !== 'existing' ) {

        throw new RuntimeException( 'Existing mapping overwritten.' );
    }

    $base = __DIR__ . '/fixture-' . bin2hex( random_bytes( 6 ) );
    mkdir( $base );
    mkdir( $base . '/inventory' );
    $app->setVendorPath( $base . '/vendor' );
    foreach ( [ 'URL', 'TOKEN', 'ALLOW_HTTP', 'ROOT', 'QUEUE', 'WORKER' ] as $key ) {

        unset( $_ENV['PROJECT_REPORTER_' . $key] );
        putenv( 'PROJECT_REPORTER_' . $key );
    }

    $check = static function ( string $source, string $action = 'status' ) use ( $controller ): void {

        $before = $_ENV;
        $worker = getenv( 'PROJECT_REPORTER_WORKER' );
        ob_start();
        $result = $controller->runAction( $action );
        ob_end_clean();
        if ( $result !== 0 || $_ENV !== $before || getenv( 'PROJECT_REPORTER_WORKER' ) !== $worker ) {

            throw new RuntimeException( "Failed configuration check for $source." );
        }
    };

    try {

        $root = str_replace( '\\', '/', $base ) . '/inventory';
        file_put_contents( $root . '/composer.json', '{}' );
        file_put_contents( $root . '/composer.lock', '{"packages":[]}' );
        $url = 'http://example.invalid/report';
        $token = str_repeat( 'a', 64 );
        $app->params['projectReporter'] = compact( 'url', 'token', 'root' ) + [ 'allowHttp' => true ];
        $check( 'Yii params' );

        unset( $app->params['projectReporter'] );
        file_put_contents( $base . '/.env', "PROJECT_REPORTER_URL=$url\nPROJECT_REPORTER_TOKEN='$token'\n"
            . "PROJECT_REPORTER_ROOT=\"$root\"\nPROJECT_REPORTER_ALLOW_HTTP=1\n" );
        $check( '.env' );

        file_put_contents( $base . '/.env', "PROJECT_REPORTER_ROOT=\"$root\"\nPROJECT_REPORTER_TOKEN=invalid\n" );
        putenv( "PROJECT_REPORTER_TOKEN=$token" );
        $_ENV['PROJECT_REPORTER_URL'] = 'invalid';
        $app->params['projectReporter'] = [ 'url' => 'https://example.invalid/report' ];
        $check( 'mixed sources and precedence' );

        $app->params['projectReporter'] += [ 'queue' => $base, 'worker' => true ];
        $check( 'empty queue worker', 'send' );
        if ( !is_file( $base . '/worker.lock' ) ) {

            throw new RuntimeException( 'Worker mode missing.' );
        }
    } finally {

        yii\helpers\FileHelper::removeDirectory( $base );
    }

    echo "Yii console checks passed.\n";
