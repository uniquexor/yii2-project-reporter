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

    echo "Yii console checks passed.\n";
