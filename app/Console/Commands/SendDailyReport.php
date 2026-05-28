<?php
namespace App\Console\Commands;

use App\Services\WhatsAppService;
use App\Models\WhatsappSetting;
use Illuminate\Console\Command;

class SendDailyReport extends Command
{
    protected $signature   = 'inventory:send-daily-report {--number= : Nomor WhatsApp tujuan} {--force : Kirim tanpa cek jadwal}';
    protected $description = 'Kirim laporan inventory harian via WhatsApp';

    public function __construct(private WhatsAppService $whatsAppService)
    {
        parent::__construct();
    }

    public function handle(): int
    {
        $isEnabled = WhatsappSetting::get('wa_enabled', '1');

        if (!$isEnabled) {
            $this->info('WhatsApp reporting is disabled.');
            return 0;
        }

        // Jika tidak pakai --force, cek apakah sekarang waktunya kirim
        if (!$this->option('force') && !$this->option('number')) {
            $scheduleEnabled = WhatsappSetting::get('wa_schedule_enabled', '1');

            if (!$scheduleEnabled) {
                $this->info('WhatsApp schedule is disabled.');
                return 0;
            }

            $scheduleTime = WhatsappSetting::get('wa_schedule_time', '17:00');
            $currentTime  = now()->format('H:i');

            // Hanya kirim jika menit ini cocok dengan jadwal
            if ($currentTime !== $scheduleTime) {
                $this->info("Not yet time to send. Scheduled: {$scheduleTime}, Current: {$currentTime}");
                return 0;
            }
        }

        $number  = $this->option('number');
        $success = $this->whatsAppService->sendDailyReport($number ?: null);

        if ($success) {
            $this->info('Daily report sent successfully.');
        } else {
            $this->error('Failed to send daily report.');
        }

        return $success ? 0 : 1;
    }
}