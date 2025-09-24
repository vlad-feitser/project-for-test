<?php

namespace App\Services;

use Google\Client as GoogleClient;
use Google\Service\Sheets;

class GoogleSheetsService
{
    public function __construct(private readonly string $credentialsPath) {}

    private function sheets(): Sheets
    {
        $client = new GoogleClient();
        $client->setAuthConfig($this->credentialsPath);
        $client->setScopes([Sheets::SPREADSHEETS]);
        $client->setApplicationName('Laravel Google Sheets Sync');
        return new Sheets($client);
    }

    public function upserUsers(string $spreadsheetId, string $sheetName, array $rows): void
    {
        $sheets = $this->sheets();

        $header = [['ID', 'Name', 'Email', 'Roles', 'Last login', 'Created At']];

        $sheets->spreadsheets_values->clear($spreadsheetId, "{$sheetName}!A2:Z", new Sheets\ClearValuesRequest());

        $sheets->spreadsheets_values->update($spreadsheetId, "{$sheetName}!A1", new Sheets\ValueRange(['values' => $header]), ['valueInputOption' => 'RAW']);

        if(!empty($rows)) {
            $sheets->spreadsheets_values->update($spreadsheetId, "{$sheetName}!A2", new Sheets\ValueRange(['values' => $rows]), ['valueInputOption' => 'RAW']);
        }
    }

    public function syncIncremental(string $spreadsheetId, string $sheetName, array $rows): void
    {
        $sheets = $this->sheets();

        $resp = $sheets->spreadsheets_values->get($spreadsheetId, "'{$sheetName}'!A2:F");
        $existing = $resp->getValues() ?? [];

        $map = [];
        foreach ($existing as $i => $row) {
            $id = $row[0] ?? null;
            if ($id) {
                $map[$id] = $i + 2;
            }
        }

        foreach ($rows as $user) {
            $id         = $user[0];
            $sheetRow   = $map[$id] ?? null;

            if ($sheetRow) {
                $range = "'{$sheetName}'!A{$sheetRow}:F{$sheetRow}";
                $sheets->spreadsheets_values->update(
                    $spreadsheetId,
                    $range,
                    new \Google\Service\Sheets\ValueRange(['values' => [ $user ]]),
                    ['valueInputOption' => 'RAW']
                );
            } else {
                $sheets->spreadsheets_values->append(
                    $spreadsheetId,
                    "'{$sheetName}'!A:F",
                    new \Google\Service\Sheets\ValueRange(['values' => [ $user ]]),
                    ['valueInputOption' => 'RAW']
                );
            }
        }

        $dbIds = array_map(fn($u) => $u[0], $rows);

        $toDelete = [];
        foreach ($map as $id => $rowIndex) {
            if (!in_array($id, $dbIds)) {
                $toDelete[] = $rowIndex;
            }
        }

        rsort($toDelete);

        if ($toDelete) {
            $meta = $sheets->spreadsheets->get($spreadsheetId);
            $sheetId = null;
            foreach ($meta->getSheets() as $sheet) {
                if ($sheet->getProperties()->getTitle() === $sheetName) {
                    $sheetId = $sheet->getProperties()->getSheetId();
                }
            }

            foreach ($toDelete as $rowIndex) {
                $request = new \Google\Service\Sheets\BatchUpdateSpreadsheetRequest([
                    'requests' => [[
                        'deleteDimension' => [
                            'range' => [
                                'sheetId'   => $sheetId,
                                'dimension' => 'ROWS',
                                'startIndex'=> $rowIndex-1,
                                'endIndex'  => $rowIndex,
                            ],
                        ],
                    ]],
                ]);
                $sheets->spreadsheets->batchUpdate($spreadsheetId, $request);
            }
        }
    }

}