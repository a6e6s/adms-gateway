<?php

namespace App\Filament\Resources\AttendancePunches;

use App\Enums\AttendanceStatus;
use App\Filament\Resources\AttendancePunches\Pages\ManageAttendancePunches;
use App\Filament\Resources\CompanyScopedResource;
use App\Models\AttendancePunch;
use App\Services\Camera\CameraSnapshotStorage;
use App\Services\CompanyAccess;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class AttendancePunchResource extends CompanyScopedResource
{
    protected static ?string $model = AttendancePunch::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClock;

    protected static string|UnitEnum|null $navigationGroup = 'Operations';

    protected static ?int $navigationSort = 10;

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('filament.navigation.groups.operations');
    }

    public static function getModelLabel(): string
    {
        return __('filament/resources/attendance-punches.model_label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('filament/resources/attendance-punches.plural_model_label');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                // Source punches are immutable and are created by the upload processor.
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('received_at', 'desc')
            ->paginationPageOptions([25])
            ->defaultPaginationPageOption(25)
            ->columns([
                TextColumn::make('company.name')->label(__('filament/resources/attendance-punches.columns.company'))->searchable(),
                TextColumn::make('occurred_at_local')->label(__('filament/resources/attendance-punches.columns.device_time'))->sortable()->searchable(),
                TextColumn::make('pin')->label(__('filament/resources/attendance-punches.columns.pin'))->searchable()->sortable(),
                TextColumn::make('employee.name')->label(__('filament/resources/attendance-punches.columns.employee'))->placeholder(__('filament.common.unmapped')),
                TextColumn::make('device.serial_number')->label(__('filament/resources/attendance-punches.columns.device'))->searchable(),
                TextColumn::make('status_code')->label(__('filament/resources/attendance-punches.columns.status'))->formatStateUsing(fn (?string $state): string => AttendanceStatus::label($state)),
                TextColumn::make('verification_code')->label(__('filament/resources/attendance-punches.columns.verification_code')),
                TextColumn::make('timezone')->label(__('filament/resources/attendance-punches.columns.timezone')),
                TextColumn::make('received_at')->label(__('filament/resources/attendance-punches.columns.received_at'))->dateTime()->sortable(),
            ])
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['device', 'employee', 'cameraEvent']))
            ->filters([
                SelectFilter::make('company_id')
                    ->label(__('filament/resources/attendance-punches.filters.company'))
                    ->relationship('company', 'name', modifyQueryUsing: fn (Builder $query): Builder => CompanyAccess::scope($query))
                    ->searchable()
                    ->preload(),
                SelectFilter::make('device_id')
                    ->label(__('filament/resources/attendance-punches.filters.device'))
                    ->relationship('device', 'serial_number', modifyQueryUsing: fn (Builder $query): Builder => CompanyAccess::scope($query))
                    ->searchable()
                    ->preload(),
                SelectFilter::make('status_code')
                    ->label(__('filament/resources/attendance-punches.columns.status'))
                    ->options([
                        '0' => AttendanceStatus::label('0'),
                        '1' => AttendanceStatus::label('1'),
                        '2' => AttendanceStatus::label('2'),
                        '3' => AttendanceStatus::label('3'),
                        '4' => AttendanceStatus::label('4'),
                        '5' => AttendanceStatus::label('5'),
                        'unknown' => __('filament/resources/attendance-punches.status_codes.unknown'),
                        'unmapped' => __('filament/resources/attendance-punches.status_codes.filter_unmapped'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        $status = $data['value'] ?? null;
                        if (! is_string($status) || $status === '') {
                            return $query;
                        }

                        if ($status === 'unknown') {
                            return $query->where(fn (Builder $query): Builder => $query->whereNull('status_code')->orWhere('status_code', ''));
                        }

                        if ($status === 'unmapped') {
                            return $query->whereNotNull('status_code')->where('status_code', '!=', '')->whereNotIn('status_code', ['0', '1', '2', '3', '4', '5']);
                        }

                        return $query->where('status_code', $status);
                    }),
                Filter::make('occurred_at_local')
                    ->label(__('filament/resources/attendance-punches.filters.device_time'))
                    ->schema([
                        DatePicker::make('from')->label(__('filament/resources/attendance-punches.filters.from')),
                        DatePicker::make('until')->label(__('filament/resources/attendance-punches.filters.until')),
                    ])
                    ->columns(2)->columnSpan(2)
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when($data['from'] ?? null, fn (Builder $query, string $date): Builder => $query->whereDate('occurred_at_local', '>=', $date))
                        ->when($data['until'] ?? null, fn (Builder $query, string $date): Builder => $query->whereDate('occurred_at_local', '<=', $date))),
            ], layout: FiltersLayout::AboveContent)
            ->recordActions([
                ViewAction::make()
                    ->label(__('filament/resources/attendance-punches.preview.action'))
                    ->modalHeading(__('filament/resources/attendance-punches.preview.heading'))
                    ->schema([
                        ImageEntry::make('snapshot')
                            ->label(__('filament/resources/attendance-punches.preview.snapshot'))
                            ->state(fn (AttendancePunch $record): ?string => $record->cameraEvent === null
                                ? null
                                : app(CameraSnapshotStorage::class)->url($record->cameraEvent))
                            ->placeholder(__('filament/resources/attendance-punches.preview.no_snapshot'))
                            ->imageHeight('24rem')
                            ->columnSpanFull(),
                        Section::make(__('filament/resources/attendance-punches.preview.punch'))
                            ->columns(2)
                            ->schema([
                                TextEntry::make('occurred_at_local')->label(__('filament/resources/attendance-punches.columns.device_time')),
                                TextEntry::make('pin')->label(__('filament/resources/attendance-punches.columns.pin')),
                                TextEntry::make('employee.name')->label(__('filament/resources/attendance-punches.columns.employee'))->placeholder(__('filament.common.unmapped')),
                                TextEntry::make('device.serial_number')->label(__('filament/resources/attendance-punches.columns.device')),
                                TextEntry::make('status_code')->label(__('filament/resources/attendance-punches.columns.status'))->formatStateUsing(fn (?string $state): string => AttendanceStatus::label($state)),
                                TextEntry::make('verification_code')->label(__('filament/resources/attendance-punches.columns.verification_code'))->placeholder('-'),
                                TextEntry::make('timezone')->label(__('filament/resources/attendance-punches.columns.timezone')),
                                TextEntry::make('received_at')->label(__('filament/resources/attendance-punches.columns.received_at'))->dateTime(),
                            ]),
                        Section::make(__('filament/resources/attendance-punches.preview.camera'))
                            ->columns(2)
                            ->schema([
                                TextEntry::make('cameraEvent.operator')->label(__('filament/resources/attendance-punches.preview.operator'))->placeholder('-'),
                                TextEntry::make('cameraEvent.status')->label(__('filament/resources/attendance-punches.preview.event_status'))->placeholder('-'),
                                TextEntry::make('cameraEvent.verify_status')->label(__('filament/resources/attendance-punches.preview.verify_status'))->placeholder('-'),
                                TextEntry::make('cameraEvent.similarity')->label(__('filament/resources/attendance-punches.preview.similarity'))->placeholder('-'),
                                TextEntry::make('cameraEvent.person_name')->label(__('filament/resources/attendance-punches.preview.person_name'))->placeholder('-'),
                                TextEntry::make('cameraEvent.person_id')->label(__('filament/resources/attendance-punches.preview.person_id'))->placeholder('-'),
                                TextEntry::make('cameraEvent.camera_device_id')->label(__('filament/resources/attendance-punches.preview.camera_device_id'))->placeholder('-'),
                                TextEntry::make('cameraEvent.source_ip')->label(__('filament/resources/attendance-punches.preview.source_ip'))->placeholder('-'),
                                TextEntry::make('cameraEvent.device_created_at')->label(__('filament/resources/attendance-punches.preview.camera_time'))->placeholder('-'),
                                TextEntry::make('cameraEvent.snapshot_path')->label(__('filament/resources/attendance-punches.preview.stored_file'))->placeholder(__('filament/resources/attendance-punches.preview.no_snapshot')),
                            ]),
                    ]),
            ])
            ->toolbarActions([]);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageAttendancePunches::route('/'),
        ];
    }
}
