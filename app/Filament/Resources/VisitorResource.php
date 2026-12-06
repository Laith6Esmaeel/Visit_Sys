<?php

namespace App\Filament\Resources;

use App\Filament\Resources\Visitors\Pages;
use App\Models\Visitor;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Schemas\Components\View;

class VisitorResource extends Resource
{
    protected static ?string $model = Visitor::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-user-group';

    protected static ?int $navigationSort = 1;

    public static function getNavigationGroup(): ?string
    {
        return __('Visits Management');
    }

    public static function getModelLabel(): string
    {
        return __('Visitor');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Visitors');
    }




    // public static function form(Schema $schema): Schema
    // {
    //     return $schema
    //         ->components([
    //             // 1. قسم مسح الهوية (يظهر فقط في صفحة الإضافة ولا يُحفظ في قاعدة البيانات)
    //             Section::make(__('filament.components.honeywell-scanner'))
    //                 ->visibleOn('create'),
    //             Section::make(__('Personal Information'))
    //                 ->columns(2)
    //                 ->schema([
    //                     TextInput::make('id_barcode_scanner')
    //                         ->label(__('Scan ID Barcode Here'))
    //                         ->placeholder(__('Ready to scan...'))
    //                         ->autofocus()
    //                         ->dehydrated(false) // لا يُحفظ في قاعدة البيانات
    //                         ->live(onBlur: false, debounce: 300)
    //                         ->extraInputAttributes([
    //                             // منع زر Enter الذي يرسله السكانر من حفظ الفورم قبل مراجعة البيانات
    //                             'onkeydown' => "if (event.key === 'Enter') { event.preventDefault(); this.dispatchEvent(new Event('input')); }",
    //                         ])
    //                         ->afterStateUpdated(function (?string $state, Set $set) {
    //                             if (empty($state) || ! str_contains($state, '#')) {
    //                                 return;
    //                             }

    //                             // تقطيع بيانات الهوية السورية المفصولة بـ #
    //                             $parts = array_map('trim', explode('#', $state));

    //                             // الترتيب القياسي لباركود الهوية السورية:
    //                             // 0: الاسم الأول | 1: الكنية | 2: اسم الأب | 3: اسم الأم | 4: محل وتاريخ الولادة | 5: الرقم الوطني
    //                             if (count($parts) >= 6) {
    //                                 $set('first_name', $parts[0] ?? null);
    //                                 $set('last_name', $parts[1] ?? null);
    //                                 $set('father_name', $parts[2] ?? null);
    //                                 $set('mother_name', $parts[3] ?? null);
    //                                 $set('address', $parts[4] ?? null);
    //                                 $set('national_id', $parts[5] ?? null);

    //                                 // تفريغ حقل المسح ليكون جاهزاً للمسح التالي
    //                                 $set('id_barcode_scanner', null);

    //                                 Notification::make()
    //                                     ->title(__('ID Card scanned successfully'))
    //                                     ->success()
    //                                     ->send();
    //                             }
    //                         }),
    //                 ])
    //                 ->visibleOn('create'),

    //             // 2. قسم المعلومات الشخصية
    //             Section::make(__('Personal Information'))
    //                 ->columns(2)
    //                 ->schema([
    //                     TextInput::make('national_id')
    //                         ->label(__('National ID'))
    //                         ->unique(ignoreRecord: true)
    //                         ->maxLength(50),
    //                     TextInput::make('phone')
    //                         ->label(__('Phone'))
    //                         ->tel()
    //                         ->maxLength(30),
    //                     TextInput::make('first_name')
    //                         ->label(__('First Name'))
    //                         ->required()
    //                         ->maxLength(100),
    //                     TextInput::make('last_name')
    //                         ->label(__('Last Name'))
    //                         ->required()
    //                         ->maxLength(100),
    //                     TextInput::make('father_name')
    //                         ->label(__('Father Name'))
    //                         ->maxLength(100),
    //                     TextInput::make('mother_name')
    //                         ->label(__('Mother Name'))
    //                         ->maxLength(100),
    //                     TextInput::make('address')
    //                         ->label(__('Address'))
    //                         ->columnSpanFull()
    //                         ->maxLength(255),
    //                 ]),
    //         ]);
    // }
    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                // 1. مكوّن ربط وقراءة قارئ الهوية Honeywell (COM3)
                View::make('filament.components.honeywell-scanner')
                    ->columnSpanFull()
                    ->visibleOn('create'),

                // 2. قسم المعلومات الشخصية
                Section::make(__('Personal Information'))
                    ->columnSpanFull()
                    ->columns(2)
                    ->schema([
                        TextInput::make('national_id')
                            ->label(__('National ID'))
                            ->unique(ignoreRecord: true)
                            ->maxLength(50),
                        TextInput::make('phone')
                            ->label(__('Phone'))
                            ->tel()
                            ->maxLength(30),
                        TextInput::make('first_name')
                            ->label(__('First Name'))
                            ->required()
                            ->maxLength(100),
                        TextInput::make('last_name')
                            ->label(__('Last Name'))
                            ->required()
                            ->maxLength(100),
                        TextInput::make('father_name')
                            ->label(__('Father Name'))
                            ->maxLength(100),
                        TextInput::make('mother_name')
                            ->label(__('Mother Name'))
                            ->maxLength(100),
                        TextInput::make('address')
                            ->label(__('Address'))
                            ->columnSpanFull()
                            ->maxLength(255),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('national_id')
                    ->label(__('National ID'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('first_name')
                    ->label(__('First Name'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('father_name')
                    ->label(__('Father Name'))
                    ->searchable(),
                TextColumn::make('last_name')
                    ->label(__('Last Name'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('phone')
                    ->label(__('Phone'))
                    ->searchable(),
                TextColumn::make('visit_records_count')
                    ->counts('visitRecords')
                    ->label(__('Visits Count'))
                    ->badge()
                    ->color('primary'),
            ])
            ->filters([])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListVisitors::route('/'),
            'create' => Pages\CreateVisitor::route('/create'),
            'edit' => Pages\EditVisitor::route('/{record}/edit'),
        ];
    }
}
