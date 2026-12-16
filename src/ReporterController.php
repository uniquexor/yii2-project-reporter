<?php
    namespace Uniquexor\Yii2ProjectReporter;

    use Uniquexor\ProjectReporter\Command;
    use Yii;
    use yii\console\Controller;

    final class ReporterController extends Controller {

        public $defaultAction = 'status';

        /**
         * Submit the dependency inventory.
         * @return int
         */
        public function actionSend(): int {

            return $this->execute( 'send' );
        }

        /**
         * Validate the inventory with the dashboard without saving it.
         * @return int
         */
        public function actionTest(): int {

            return $this->execute( 'test' );
        }

        /**
         * Print the inventory locally.
         * @return int
         */
        public function actionPreview(): int {

            return $this->execute( 'preview' );
        }

        /**
         * Check local configuration and dependency counts.
         * @return int
         */
        public function actionStatus(): int {

            return $this->execute( 'status' );
        }

        /**
         * @param string $action
         * @return int
         */
        private function execute( string $action ): int {

            $root = $_ENV['PROJECT_REPORTER_ROOT'] ?? getenv( 'PROJECT_REPORTER_ROOT' );
            return Command::run( $action, $root ?: dirname( Yii::$app->vendorPath ), [
                'framework' => 'yii2',
                'framework_version' => Yii::getVersion(),
            ] );
        }
    }
