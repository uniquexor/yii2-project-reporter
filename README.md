# Yii 2 Project Reporter

Console integration for [Project Reporter](https://github.com/uniquexor/project-reporter). Requires PHP 8.1+, ext-curl and an existing Yii 2 application with the Yii Composer plugin enabled.

## Install from Packagist

Run this command in your Yii application root. The [extension](https://packagist.org/packages/uniquexor/yii2-project-reporter) pulls in the core package automatically.

```sh
composer require uniquexor/yii2-project-reporter
```

The extension registers the reporter controller when the console application starts. It keeps existing controller mappings and does not register web routes, schedule jobs or run reports on page requests.

## Configure

The console commands automatically read `.env` from the parent of Yii's vendor directory. No changes to the console entry script are required.

```dotenv
PROJECT_REPORTER_URL=https://dashboard.example.com/api/reports/submit?id=123
PROJECT_REPORTER_TOKEN=replace_with_your_token
```

Alternatively, include this entry in the console application's params array (`Yii::$app->params`).

```php
return [
    'projectReporter' => [
        'url' => 'https://dashboard.example.com/api/reports/submit?id=123',
        'token' => 'replace_with_your_token',
    ],
];
```

Each setting uses the first non-null value from Yii params, `$_ENV`, `getenv()` and finally the project `.env` file. For example, set only `url` in params and keep the token in `.env`. Empty strings and `false` override lower-priority values. Keep the token private and omit the Bearer prefix.

| Yii key under `projectReporter` | Environment variable | Purpose |
| --- | --- | --- |
| `url` | `PROJECT_REPORTER_URL` | Dashboard submission endpoint |
| `token` | `PROJECT_REPORTER_TOKEN` | Project token |
| `root` | `PROJECT_REPORTER_ROOT` | Absolute inventory path, defaults to the directory containing `vendor`. Changing it leaves the `.env` location unchanged. |
| `allowHttp` | `PROJECT_REPORTER_ALLOW_HTTP` | Set to `true` in PHP or `1` in the environment only on trusted development networks. HTTP sends the token in cleartext. |
| `queue` | `PROJECT_REPORTER_QUEUE` | Optional private writable directory for queued submissions |
| `worker` | `PROJECT_REPORTER_WORKER` | Set to `true` in PHP or `1` in the environment to process queued submissions. Usually set only for the worker process. |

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

To run the tests from this repository, add your usual Yii 2 asset repository. Enable the trusted yiisoft/yii2-composer plugin. Run `composer install` and `composer test`.
