<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ProposalResource\Pages;
use App\Filament\Resources\ProposalResource\RelationManagers;
use App\Models\Proposal;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Filament\Notifications\Notification;

class ProposalResource extends Resource
{
    protected static ?string $model = Proposal::class;

    protected static ?string $navigationIcon = 'heroicon-o-document-text';

    protected static ?string $modelLabel = 'Proposal';

    protected static ?string $pluralModelLabel = 'Proposals';

    protected static ?string $navigationGroup = 'Penelitian';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Informasi Dasar Proposal')
                    ->schema([
                        Forms\Components\TextInput::make('title')
                            ->label('Judul Penelitian')
                            ->required()
                            ->maxLength(500)
                            ->columnSpanFull(),

                        Forms\Components\Select::make('scheme')
                            ->label('Skema Penelitian')
                            ->options([
                                'dasar' => 'Penelitian Dasar',
                                'terapan' => 'Penelitian Terapan',
                                'pengembangan' => 'Penelitian Pengembangan',
                                'kolaboratif' => 'Penelitian Kolaboratif',
                            ])
                            ->required()
                            ->placeholder('Pilih Skema Penelitian'),

                        Forms\Components\Select::make('ketua_id')
                            ->label('Ketua Peneliti')
                            ->options(User::where('is_dosen_tetap', true)
                                ->where('status', 'aktif')
                                ->pluck('name', 'id'))
                            ->required()
                            ->searchable()
                            ->placeholder('Pilih Ketua Peneliti')
                            ->helperText('Hanya dosen tetap yang dapat menjadi ketua peneliti'),

                        Forms\Components\TextInput::make('budget')
                            ->label('Anggaran (Rp)')
                            ->numeric()
                            ->required()
                            ->prefix('Rp')
                            ->formatStateUsing(fn ($state) => number_format($state, 0, ',', '.'))
                            ->dehydrateStateUsing(fn ($state) => (float) str_replace(['.', ','], ['', '.'], $state)),
                    ])
                    ->columns(2),

                Forms\Components\Section::make('Detail Proposal')
                    ->schema([
                        Forms\Components\Textarea::make('background')
                            ->label('Latar Belakang')
                            ->required()
                            ->rows(4)
                            ->columnSpanFull(),

                        Forms\Components\Textarea::make('problem_formulation')
                            ->label('Rumusan Masalah')
                            ->required()
                            ->rows(4)
                            ->columnSpanFull(),

                        Forms\Components\Textarea::make('methodology')
                            ->label('Metodologi Penelitian')
                            ->required()
                            ->rows(4)
                            ->columnSpanFull(),
                    ]),

                Forms\Components\Section::make('Timeline & Status')
                    ->schema([
                        Forms\Components\KeyValue::make('timeline')
                            ->label('Timeline Kegiatan')
                            ->keyLabel('Kegiatan')
                            ->valueLabel('Waktu')
                            ->default([
                                'Persiapan' => 'Bulan 1',
                                'Pelaksanaan' => 'Bulan 2-4',
                                'Pelaporan' => 'Bulan 5-6',
                            ])
                            ->columnSpanFull(),

                        Forms\Components\Select::make('status')
                            ->label('Status')
                            ->options([
                                'draft' => 'Draft',
                                'submitted' => 'Disubmit',
                                'under_review' => 'Dalam Review',
                                'approved' => 'Disetujui',
                                'rejected' => 'Ditolak',
                            ])
                            ->default('draft')
                            ->required(),

                        Forms\Components\TextInput::make('submission_year')
                            ->label('Tahun Pengajuan')
                            ->numeric()
                            ->default(date('Y'))
                            ->required()
                            ->minValue(2020)
                            ->maxValue(date('Y') + 1),
                    ])
                    ->columns(2),

                // Alert untuk periode pendaftaran
                Forms\Components\Placeholder::make('submission_period_alert')
                    ->label('')
                    ->content(function () {
                        $currentMonth = date('n');
                        if ($currentMonth !== 2) {
                            return '⚠️ PERHATIAN: Pengajuan proposal hanya dapat dilakukan pada bulan Februari!';
                        }

                        $remainingQuota = Proposal::getRemainingQuota();
                        return "✅ Periode pengajuan aktif. Sisa kuota: {$remainingQuota}/25";
                    })
                    ->columnSpanFull()
                    ->extraAttributes([
                        'class' => date('n') !== 2 ? 'text-red-600 font-semibold' : 'text-green-600 font-semibold'
                    ]),
            ])
            ->disabled(fn () => date('n') !== 2); // Disable form jika bukan bulan Februari
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('title')
                    ->label('Judul Penelitian')
                    ->searchable()
                    ->sortable()
                    ->limit(80)
                    ->tooltip(function (Tables\Columns\TextColumn $column): ?string {
                        $state = $column->getState();
                        return mb_strlen($state) > 80 ? $state : null;
                    }),

                Tables\Columns\TextColumn::make('ketua.name')
                    ->label('Ketua Peneliti')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('scheme')
                    ->label('Skema')
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'dasar' => 'Penelitian Dasar',
                        'terapan' => 'Penelitian Terapan',
                        'pengembangan' => 'Penelitian Pengembangan',
                        'kolaboratif' => 'Penelitian Kolaboratif',
                        default => $state,
                    })
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'dasar' => 'info',
                        'terapan' => 'success',
                        'pengembangan' => 'warning',
                        'kolaboratif' => 'primary',
                        default => 'gray',
                    }),

                Tables\Columns\TextColumn::make('budget')
                    ->label('Anggaran')
                    ->formatStateUsing(fn ($state) => 'Rp ' . number_format($state, 0, ',', '.'))
                    ->sortable(),

                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'draft' => 'gray',
                        'submitted' => 'warning',
                        'under_review' => 'info',
                        'approved' => 'success',
                        'rejected' => 'danger',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'draft' => 'Draft',
                        'submitted' => 'Disubmit',
                        'under_review' => 'Dalam Review',
                        'approved' => 'Disetujui',
                        'rejected' => 'Ditolak',
                        default => $state,
                    }),

                Tables\Columns\TextColumn::make('submission_year')
                    ->label('Tahun')
                    ->sortable(),

                Tables\Columns\TextColumn::make('submitted_at')
                    ->label('Tanggal Submit')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Dibuat')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('scheme')
                    ->label('Skema')
                    ->options([
                        'dasar' => 'Penelitian Dasar',
                        'terapan' => 'Penelitian Terapan',
                        'pengembangan' => 'Penelitian Pengembangan',
                        'kolaboratif' => 'Penelitian Kolaboratif',
                    ]),

                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'draft' => 'Draft',
                        'submitted' => 'Disubmit',
                        'under_review' => 'Dalam Review',
                        'approved' => 'Disetujui',
                        'rejected' => 'Ditolak',
                    ]),

                Tables\Filters\SelectFilter::make('submission_year')
                    ->label('Tahun')
                    ->options(function () {
                        $currentYear = date('Y');
                        $years = [];
                        for ($i = $currentYear; $i >= 2020; $i--) {
                            $years[$i] = $i;
                        }
                        return $years;
                    }),

                Tables\Filters\Filter::make('current_quota')
                    ->label('Kuota Tahun Ini')
                    ->query(fn (Builder $query): Builder => $query->byYear(date('Y')))
                    ->indicator('Tahun ' . date('Y')),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make()
                    ->label('Buat Proposal Baru')
                    ->icon('heroicon-o-plus')
                    ->before(function () {
                        // Cek apakah masih dalam periode pendaftaran (Februari)
                        if (date('n') !== 2) {
                            Notification::make()
                                ->title('Periode Pendaftaran Tertutup')
                                ->body('Pengajuan proposal hanya dapat dilakukan pada bulan Februari.')
                                ->danger()
                                ->send();

                            return false; // Cancel action
                        }

                        // Cek kuota tersisa
                        $remainingQuota = Proposal::getRemainingQuota();
                        if ($remainingQuota <= 0) {
                            Notification::make()
                                ->title('Kuota Habis')
                                ->body('Kuota proposal untuk tahun ini sudah habis (25 proposal).')
                                ->danger()
                                ->send();

                            return false; // Cancel action
                        }

                        return true;
                    }),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make()
                    ->visible(fn (Proposal $record): bool =>
                        in_array($record->status, ['draft', 'submitted']) && date('n') === 2
                    ),
                Tables\Actions\Action::make('submit')
                    ->label('Submit')
                    ->icon('heroicon-o-paper-airplane')
                    ->color('success')
                    ->visible(fn (Proposal $record): bool => $record->status === 'draft')
                    ->requiresConfirmation()
                    ->action(function (Proposal $record) {
                        $record->update([
                            'status' => 'submitted',
                            'submitted_at' => now(),
                        ]);

                        Notification::make()
                            ->title('Proposal Berhasil Disubmit')
                            ->body('Proposal Anda telah berhasil disubmit untuk review.')
                            ->success()
                            ->send();
                    }),
                Tables\Actions\DeleteAction::make()
                    ->visible(fn (Proposal $record): bool => $record->status === 'draft'),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make()
                        ->visible(fn () => date('n') === 2),
                ]),
            ])
            ->defaultSort('created_at', 'desc')
            ->poll('30s'); // Auto refresh setiap 30 detik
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
            'index' => Pages\ListProposals::route('/'),
            'create' => Pages\CreateProposal::route('/create'),
            'edit' => Pages\EditProposal::route('/{record}/edit'),
        ];
    }
}
