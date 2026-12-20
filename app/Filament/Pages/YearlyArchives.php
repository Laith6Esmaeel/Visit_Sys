<?php

namespace App\Filament\Pages;

use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;

class YearlyArchives extends Page
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-archive-box';

    protected static ?int $navigationSort = 6;

    protected string $view = 'filament.pages.yearly-archives';

    public static function getNavigationGroup(): ?string
    {
        return __('Visits Management');
    }

    public static function getNavigationLabel(): string
    {
        return __('Yearly Archives');
    }

    public function getTitle(): string
    {
        return __('Yearly Archives');
    }

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user && $user->hasAnyRole(['super_admin', 'general_manager']);
    }

    protected function getHeaderActions(): array
    {
        $years = [];
        for ($y = now()->year; $y >= now()->year - 5; $y--) {
            $years[$y] = (string) $y;
        }

        return [
            Action::make('run_archive')
                ->label(__('Archive Year Now'))
                ->icon('heroicon-o-archive-box-arrow-down')
                ->color('warning')
                ->form([
                    Select::make('year')
                        ->label(__('Year'))
                        ->options($years)
                        ->default(now()->subYear()->year)
                        ->required(),
                ])
                ->requiresConfirmation()
                ->action(function (array $data) {
                    Artisan::call('visits:archive-yearly', ['--year' => $data['year']]);

                    Notification::make()
                        ->title(__('Archive process completed'))
                        ->body(trim(Artisan::output()))
                        ->success()
                        ->send();
                }),
        ];
    }

    public function getArchiveFilesProperty(): array
    {
        $disk = Storage::disk('local');

        if (! $disk->exists('archives')) {
            return [];
        }

        return collect($disk->files('archives'))
            ->map(fn($path) => [
                'path' => $path,
                'name' => basename($path),
                'size' => round($disk->size($path) / 1024, 2) . ' KB',
                'date' => date('Y-m-d H:i', $disk->lastModified($path)),
            ])
            ->sortByDesc('date')
            ->values()
            ->all();
    }

    public function downloadFile(string $path)
    {
        abort_unless(str_starts_with($path, 'archives/') && Storage::disk('local')->exists($path), 404);

        return response()->download(Storage::disk('local')->path($path));
    }
}
