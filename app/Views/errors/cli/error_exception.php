<?php
// Used by both the CLI exception handler and BaseCommand::showError().
if (isset($exception) && $exception instanceof \Throwable) {
    $message = ENVIRONMENT === 'production'
        ? 'Application error. Consult the application logs.'
        : get_class($exception) . ': ' . $exception->getMessage()
            . PHP_EOL . $exception->getFile() . ':' . $exception->getLine();
} else {
    $message = 'Application error. Consult the application logs.';
}
fwrite(STDERR, $message . PHP_EOL);
