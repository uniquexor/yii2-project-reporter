# Yii 2 Project Reporter

Console integration for [Project Reporter](https://github.com/uniquexor/project-reporter). Requires PHP 8.1+, ext-curl and an existing Yii 2 application with the Yii Composer plugin enabled.

## Install from GitHub

Configure the two VCS repositories once in your application root. Composer resolves repositories from the root project.

```sh
composer config repositories.project-reporter vcs https://github.com/uniquexor/project-reporter
composer config repositories.yii2-project-reporter vcs https://github.com/uniquexor/yii2-project-reporter
composer require "uniquexor/yii2-project-reporter:^0.1"
```

The extension registers the reporter controller when the console application starts. It keeps existing controller mappings and does not register web routes, schedule jobs or run reports on page requests.

## Configure

Set these variables in the console process environment or in a .env file already loaded by your Yii console entry script.

```dotenv
PROJECT_REPORTER_URL=https://dashboard.example.com/api/reports/submit?id=123
PROJECT_REPORTER_TOKEN=
```

Use the token alone without the Bearer prefix. Keep it private. The default project root is the parent of Yii's vendor directory. Set `PROJECT_REPORTER_ROOT` to an absolute path for a different layout. For trusted development networks only, `PROJECT_REPORTER_ALLOW_HTTP=1` permits plain HTTP, which sends the token in cleartext.

## Verify and schedule

```sh
php yii reporter/preview
php yii reporter/status
php yii reporter/test
php yii reporter/send
```

Preview prints package names, versions, constraints, development and direct dependency flags, PHP and Yii versions. Status checks local settings and counts. Test sends the inventory for validation without saving it. Send replaces the latest snapshot. Review the [payload and supported lock files](https://github.com/uniquexor/project-reporter#scope-and-payload) before sending.

Example daily cron job with the configuration available to the job

```cron
0 3 * * * cd /var/www/project && /usr/bin/php yii reporter/send
```

On Windows use Task Scheduler with php.exe as the program, `yii reporter/send` as arguments and the project root as the working directory.

## Development

To run the tests from this repository, first configure the core package using the first VCS command above and add your usual Yii 2 asset repository. Enable the trusted yiisoft/yii2-composer plugin. Run `composer install` and `composer test`.
