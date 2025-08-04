<?php

namespace App\Filament\Resources;

use App\Filament\Resources\MandatoryResearchTrackingResource\Pages;
use App\Filament\Resources\MandatoryResearchTrackingResource\RelationManagers;
use App\Models\MandatoryResearchTracking;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class MandatoryResearchTrackingResource extends Resource
{
    protected static ?string $model = MandatoryResearchTracking::class;

    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document-check';

    protected static ?string $modelLabel = 'Tracking Kewajiban Penelitian';

    protected static ?string $pluralModelLabel = 'Tracking Kewajiban Penelitian';

    protected static ?string $navigationGroup = 'Monitoring & Compliance';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Informasi Dosen')
                    ->schema([
                        Forms\Components\Select::make('user_id')
                            ->label('Dosen')
                            ->relationship('user', 'name')
                            ->searchable()
                            ->preload()
                            ->required()
                            ->createOptionForm([
                                Forms\Components\TextInput::make('name')
                                    ->required(),
                                Forms\Components\TextInput::make('email')
                                    ->email()
                                    ->required(),
                                Forms\Components\TextInput::make('nidn')
                                    ->label('NIDN'),
                                Forms\Components\Toggle::make('is_dosen_tetap')
                                    ->label('Dosen Tetap')
                                    ->default(true),
                            ]),

                        Forms\Components\TextInput::make('academic_year')
                            ->label('Tahun Akademik')
                            ->placeholder('2024/2025')
                            ->default(date('Y') . '/' . (date('Y') + 1))
                            ->required(),
                    ])
                    ->columns(2),

                Forms\Components\Section::make('Status Penelitian')
                    ->schema([
                        Forms\Components\Select::make('research_type')
                            ->label('Jenis Penelitian')
                            ->options([
                                'hibah_internal' => 'Hibah Internal',
                                'mandiri' => 'Mandiri',
                                'none' => 'Tidak Ada',
                            ])
                            ->required()
                            ->reactive()
                            ->afterStateUpdated(function ($state, callable $set) {
                                if ($state === 'none') {
                                    $set('research_id', null);
                                    $set('compliance_status', 'non_compliant');
                                }
                            }),

                        Forms\Components\Select::make('research_id')
                            ->label('Penelitian')
                            ->relationship('research', 'contract_number')
                            ->searchable()
                            ->preload()
                            ->visible(fn (callable $get) => in_array($get('research_type'), ['hibah_internal', 'mandiri'])),

                        Forms\Components\Select::make('community_service_id')
                            ->label('Pengabdian Masyarakat')
                            ->relationship('communityService', 'title')
                            ->searchable()
                            ->preload(),
                    ])
                    ->columns(2),

                Forms\Components\Section::make('Status Compliance')
                    ->schema([
                        Forms\Components\Select::make('compliance_status')
                            ->label('Status Compliance')
                            ->options([
                                'compliant' => 'Compliant',
                                'partial' => 'Partial',
                                'non_compliant' => 'Non-Compliant',
                            ])
                            ->required()
                            ->helperText('Compliant: Memenuhi semua kewajiban, Partial: Memenuhi sebagian, Non-Compliant: Tidak memenuhi'),

                        Forms\Components\Textarea::make('notes')
                            ->label('Catatan')
                            ->rows(3)
                            ->placeholder('Catatan tambahan mengenai status compliance...'),
                    ])
                    ->columns(2),

                Forms\Components\Section::make('Status Reminder & Penalty')
                    ->schema([
                        Forms\Components\Toggle::make('reminder_sent')
                            ->label('Reminder Sudah Dikirim')
                            ->default(false),

                        Forms\Components\Toggle::make('penalty_applied')
                            ->label('Penalty Diterapkan')
                            ->default(false)
                            ->helperText('Apakah penalty (blokir submission baru) sudah diterapkan?'),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('user.name')
                    ->label('Nama Dosen')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('user.nidn')
                    ->label('NIDN')
                    ->searchable(),

                Tables\Columns\TextColumn::make('academic_year')
                    ->label('Tahun Akademik')
                    ->sortable(),

                Tables\Columns\TextColumn::make('research_type')
                    ->label('Jenis Penelitian')
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'hibah_internal' => 'Hibah Internal',
                        'mandiri' => 'Mandiri',
                        'none' => 'Tidak Ada',
                        default => $state,
                    })
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'hibah_internal' => 'success',
                        'mandiri' => 'info',
                        'none' => 'danger',
                        default => 'gray',
                    }),

                Tables\Columns\TextColumn::make('research.contract_number')
                    ->label('No. Kontrak Penelitian')
                    ->placeholder('-')
                    ->toggleable(),

                Tables\Columns\TextColumn::make('communityService.title')
                    ->label('Pengabdian')
                    ->limit(30)
                    ->placeholder('-')
                    ->toggleable(),

                Tables\Columns\TextColumn::make('compliance_status')
                    ->label('Status Compliance')
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'compliant' => 'Compliant',
                        'partial' => 'Partial',
                        'non_compliant' => 'Non-Compliant',
                        default => $state,
                    })
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'compliant' => 'success',
                        'partial' => 'warning',
                        'non_compliant' => 'danger',
                        default => 'gray',
                    }),

                Tables\Columns\IconColumn::make('reminder_sent')
                    ->label('Reminder')
                    ->boolean()
                    ->trueIcon('heroicon-o-envelope')
                    ->falseIcon('heroicon-o-envelope-open')
                    ->trueColor('success')
                    ->falseColor('gray'),

                Tables\Columns\IconColumn::make('penalty_applied')
                    ->label('Penalty')
                    ->boolean()
                    ->trueIcon('heroicon-o-no-symbol')
                    ->falseIcon('heroicon-o-check-circle')
                    ->trueColor('danger')
                    ->falseColor('success'),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Dibuat')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('compliance_status')
                    ->label('Status Compliance')
                    ->options([
                        'compliant' => 'Compliant',
                        'partial' => 'Partial',
                        'non_compliant' => 'Non-Compliant',
                    ]),

                Tables\Filters\SelectFilter::make('research_type')
                    ->label('Jenis Penelitian')
                    ->options([
                        'hibah_internal' => 'Hibah Internal',
                        'mandiri' => 'Mandiri',
                        'none' => 'Tidak Ada',
                    ]),

                Tables\Filters\SelectFilter::make('academic_year')
                    ->label('Tahun Akademik')
                    ->options([
                        date('Y') . '/' . (date('Y') + 1) => date('Y') . '/' . (date('Y') + 1),
                        (date('Y') - 1) . '/' . date('Y') => (date('Y') - 1) . '/' . date('Y'),
                        (date('Y') - 2) . '/' . (date('Y') - 1) => (date('Y') - 2) . '/' . (date('Y') - 1),
                    ]),

                Tables\Filters\TernaryFilter::make('reminder_sent')
                    ->label('Reminder Dikirim'),

                Tables\Filters\TernaryFilter::make('penalty_applied')
                    ->label('Penalty Diterapkan'),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\Action::make('send_reminder')
                    ->label('Kirim Reminder')
                    ->icon('heroicon-o-envelope')
                    ->color('warning')
                    ->visible(fn (MandatoryResearchTracking $record): bool =>
                        !$record->reminder_sent && $record->compliance_status !== 'compliant'
                    )
                    ->requiresConfirmation()
                    ->action(function (MandatoryResearchTracking $record) {
                        $record->update(['reminder_sent' => true]);

                        // TODO: Implement actual email sending
                        \Filament\Notifications\Notification::make()
                            ->title('Reminder Terkirim')
                            ->body('Reminder compliance telah dikirim ke ' . $record->user->name)
                            ->success()
                            ->send();
                    }),

                Tables\Actions\Action::make('apply_penalty')
                    ->label('Terapkan Penalty')
                    ->icon('heroicon-o-no-symbol')
                    ->color('danger')
                    ->visible(fn (MandatoryResearchTracking $record): bool =>
                        !$record->penalty_applied && $record->compliance_status === 'non_compliant'
                    )
                    ->requiresConfirmation()
                    ->action(function (MandatoryResearchTracking $record) {
                        $record->update(['penalty_applied' => true]);

                        \Filament\Notifications\Notification::make()
                            ->title('Penalty Diterapkan')
                            ->body('Penalty telah diterapkan untuk ' . $record->user->name)
                            ->danger()
                            ->send();
                    }),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                    Tables\Actions\BulkAction::make('bulk_send_reminder')
                        ->label('Kirim Reminder Massal')
                        ->icon('heroicon-o-envelope')
                        ->color('warning')
                        ->requiresConfirmation()
                        ->action(function (\Illuminate\Database\Eloquent\Collection $records) {
                            $count = $records->where('reminder_sent', false)->count();
                            $records->where('reminder_sent', false)->each->update(['reminder_sent' => true]);

                            \Filament\Notifications\Notification::make()
                                ->title('Reminder Massal Terkirim')
                                ->body("$count reminder telah dikirim")
                                ->success()
                                ->send();
                        }),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListMandatoryResearchTrackings::route('/'),
            'create' => Pages\CreateMandatoryResearchTracking::route('/create'),
            'edit' => Pages\EditMandatoryResearchTracking::route('/{record}/edit'),
        ];
    }
}
