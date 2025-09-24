<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\GoogleSheetsService;
use Illuminate\Console\Command;

class SyncUsersToGoogleSheet extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'users:sync-google-sheet';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Sync users to Google Sheet';

    public function __construct(private GoogleSheetsService $sheets) { parent::__construct(); }

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $spreadsheetId = (string) env('GOOGLE_SHEETS_SPREADSHEET_ID');
        $sheetName     = (string) env('GOOGLE_SHEETS_TAB', 'Users');

        $users = User::query()
            ->select(['id', 'name', 'email', 'last_login', 'created_at'])
            ->with('roles:id,name')
            ->whereDoesntHave('roles', function($q) {
                $q->where('name', 'admin');
            })
            ->orderBy('id')
            ->get()
            ->map(function (User $u) {
                return [
                    (string) $u->id,
                    (string) $u->name,
                    (string) $u->email,
                    (string) $u->role,
                    $u->last_login?->format('Y-m-d H:i:s') ?? '',
                    $u->created_at?->format('Y-m-d H:i:s') ?? '',
                ];
            })
            ->values() 
            ->all();
        
        $this->sheets->syncIncremental($spreadsheetId, $sheetName, $users);

        $this->info('Users synced to Google Sheets.');
        return self::SUCCESS;
    }
}
