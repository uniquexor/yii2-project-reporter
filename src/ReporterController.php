<?php
    namespace Uniquexor\Yii2ProjectReporter;

    use Dotenv\Dotenv;
    use Dotenv\Exception\ExceptionInterface;
    use Uniquexor\ProjectReporter\Command;
    use Yii;
    use yii\console\Controller;

    final class ReporterController extends Controller {

        public $defaultAction = 'status';

        private const SETTINGS = [
            'url' => 'PROJECT_REPORTER_URL',
            'token' => 'PROJECT_REPORTER_TOKEN',
            'root' => 'PROJECT_REPORTER_ROOT',
            'allowHttp' => 'PROJECT_REPORTER_ALLOW_HTTP',
            'queue' => 'PROJECT_REPORTER_QUEUE',
            'worker' => 'PROJECT_REPORTER_WORKER',
        ];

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

            $base = dirname( Yii::$app->vendorPath );
            $params = Yii::$app->params['projectReporter'] ?? [];
            if ( !is_array( $params ) ) {

                $this->stderr( "projectReporter must be an array.\n" );
                return 1;
            }

            try {

                $file = Dotenv::createArrayBacked( $base )->safeLoad();
            } catch ( ExceptionInterface ) {

                // Parser errors may contain secrets from the offending line.
                $this->stderr( "Cannot parse the project .env file.\n" );
                return 1;
            }

            $settings = [];
            foreach ( self::SETTINGS as $key => $name ) {

                $process = getenv( $name );
                $value = $params[ $key ] ?? $_ENV[ $name ] ?? ( $process !== false ? $process : ( $file[ $name ] ?? '' ) );
                if ( !is_scalar( $value ) ) {

                    $this->stderr( "Invalid projectReporter setting: $key.\n" );
                    return 1;
                }
                $settings[ $name ] = (string) $value;
            }

            // The core reads $_ENV, except for the worker flag which uses getenv().
            $environment = $_ENV;
            $worker = getenv( 'PROJECT_REPORTER_WORKER' );
            $workerMode = $settings['PROJECT_REPORTER_WORKER'] === '1';
            $changeWorker = $action === 'send' && ( $worker === '1' ) !== $workerMode;
            if ( $changeWorker && !putenv( 'PROJECT_REPORTER_WORKER=' . (int) $workerMode ) ) {

                $this->stderr( "Cannot set reporter worker mode.\n" );
                return 1;
            }
            try {

                $_ENV = $settings + $_ENV;
                return Command::run( $action, $settings['PROJECT_REPORTER_ROOT'] ?: $base, [
                    'framework' => 'yii2',
                    'framework_version' => Yii::getVersion(),
                ] );
            } finally {

                $_ENV = $environment;
                if ( $changeWorker ) {

                    putenv( $worker === false ? 'PROJECT_REPORTER_WORKER' : 'PROJECT_REPORTER_WORKER=' . $worker );
                }
            }
        }
    }
