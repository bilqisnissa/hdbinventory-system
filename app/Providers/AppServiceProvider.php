<?php
namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Storage;
use League\Flysystem\Filesystem;
use Masbug\Flysystem\GoogleDriveAdapter;
use Google\Client;
use Google\Service\Drive;
use Illuminate\Filesystem\FilesystemAdapter;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        Storage::extend('google', function ($app, $config) {
            try {
                $client = new Client();
                $client->setClientId($config['clientId']);
                $client->setClientSecret($config['clientSecret']);
                $client->refreshToken($config['refreshToken']);

                $service = new Drive($client);

                // Tambahkan options dengan folder ID
                $options = [
                    'useDisplayPaths' => false,
                ];

                $adapter = new GoogleDriveAdapter(
                    $service,
                    $config['folder'],  // folder ID langsung
                    $options
                );

                $filesystem = new Filesystem($adapter);

                return new FilesystemAdapter($filesystem, $adapter, $config);

            } catch (\Exception $e) {
                \Illuminate\Support\Facades\Log::error('Google Drive error: ' . $e->getMessage());
                throw $e;
            }
        });
    }
}