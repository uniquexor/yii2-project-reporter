<?php
    namespace Uniquexor\Yii2ProjectReporter;

    use yii\base\BootstrapInterface;
    use yii\console\Application;

    final class Bootstrap implements BootstrapInterface {

        /**
         * @inheritdoc
         */
        public function bootstrap( $app ): void {

            if ( $app instanceof Application && !isset( $app->controllerMap['reporter'] ) ) {

                $app->controllerMap['reporter'] = ReporterController::class;
            }
        }
    }
