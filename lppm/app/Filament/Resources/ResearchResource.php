<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ResearchResource\Pages;
use App\Filament\Resources\ResearchResource\RelationManagers;
use App\Models\Research;
use App\Models\Proposal;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Carbon\Carbon;

class ResearchResource extends Resource
{
    protected static ?string $model = Research::class;

    protected static ?string $navigationIcon = 'heroicon-o-beaker';

    protected static ?string $modelLabel = 'Penelitian';

    protected static ?string $pluralModelLabel = 'Penelitian';

    protected static ?string $navigationGroup = 'Penelitian';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Informasi Dasar')
                    ->schema([
                        Forms\Components\Select::make('proposal_id')
                            ->label('Proposal')
                            ->options(Proposal::where('status', 'approved')->with('ketua')->get()->pluck('title', 'id'))
                            ->required()
                            ->searchable()
                            ->placeholder('Pilih Proposal yang Disetujui')
                            ->reactive()
                            ->afterStateUpdated(function ($state, callable $set) {
                                if ($state) {
                                    $proposal = Proposal::find($state);
                                    if ($proposal) {
                                        $set('contract_number', 'CONTRACT-' . date('Y') . '-' . str_pad($state, 4, '0', STR_PAD_LEFT));
                                    }
                                }
                            }),

                        Forms\Components\Select::make('type')
                            ->label('Jenis Penelitian')
                            ->options([
                                'hibah_internal' => 'Hibah Internal',
                                'mandiri' => 'Penelitian Mandiri',
                            ])
                            ->required()
                            ->placeholder('Pilih Jenis Penelitian')
                            ->helperText('Hibah Internal: Full workflow | Mandiri: Hanya laporan aktivitas'),

                        Forms\Components\TextInput::make('contract_number')
                            ->label('Nomor Kontrak')
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(100)
                            ->placeholder('CONTRACT-YYYY-XXXX'),
                    ])
                    ->columns(2),

                Forms\Components\Section::make('Timeline Penelitian')
                    ->schema([
                        Forms\Components\DatePicker::make('start_date')
                            ->label('Tanggal Mulai')
                            ->required()
                            ->reactive()
                            ->afterStateUpdated(function ($state, callable $set) {
                                if ($state) {
                                    // Auto set end date 6 months later
                                    $endDate = Carbon::parse($state)->addMonths(6);
                                    $set('end_date', $endDate->format('Y-m-d'));

                                    // Auto set output deadline 6 months after completion
                                    $outputDeadline = $endDate->addMonths(6);
                                    $set('output_deadline', $outputDeadline->format('Y-m-d'));
                                }
                            }),

                        Forms\Components\DatePicker::make('end_date')
                            ->label('Tanggal Selesai')
                            ->required()
                            ->after('start_date'),

                        Forms\Components\DatePicker::make('output_deadline')
                            ->label('Deadline Output')
                            ->required()
                            ->after('end_date')
                            ->helperText('6 bulan setelah penelitian selesai'),
                    ])
                    ->columns(3),

                Forms\Components\Section::make('Status & Progress')
                    ->schema([
                        Forms\Components\Select::make('status')
                            ->label('Status')
                            ->options([
                                'active' => 'Aktif',
                                'completed' => 'Selesai',
                                'cancelled' => 'Dibatalkan',
                                'overdue' => 'Terlambat',
                            ])
                            ->default('active')
                            ->required(),

                        Forms\Components\TextInput::make('progress_percentage')
                            ->label('Progress (%)')
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(100)
                            ->default(0)
                            ->suffix('%'),

                        Forms\Components\Toggle::make('output_submitted')
                            ->label('Output Sudah Diserahkan')
                            ->default(false),

                        Forms\Components\Toggle::make('seminar_completed')
                            ->label('Seminar Sudah Dilaksanakan')
                            ->default(false),
                    ])
                    ->columns(2),

                Forms\Components\Section::make('Pencairan Dana (50% - 25% - 25%)')
                    ->schema([
                        Forms\Components\Grid::make(3)
                            ->schema([
                                Forms\Components\Fieldset::make('Pencairan 1 (50%)')
                                    ->schema([
                                        Forms\Components\TextInput::make('fund_disbursement_1')
                                            ->label('Nominal (Rp)')
                                            ->numeric()
                                            ->prefix('Rp')
                                            ->default(0),

                                        Forms\Components\DatePicker::make('disbursement_1_date')
                                            ->label('Tanggal Pencairan'),
                                    ]),

                                Forms\Components\Fieldset::make('Pencairan 2 (25%)')
                                    ->schema([
                                        Forms\Components\TextInput::make('fund_disbursement_2')
                                            ->label('Nominal (Rp)')
                                            ->numeric()
                                            ->prefix('Rp')
                                            ->default(0),

                                        Forms\Components\DatePicker::make('disbursement_2_date')
                                            ->label('Tanggal Pencairan'),
                                    ]),

                                Forms\Components\Fieldset::make('Pencairan 3 (25%)')
                                    ->schema([
                                        Forms\Components\TextInput::make('fund_disbursement_3')
                                            ->label('Nominal (Rp)')
                                            ->numeric()
                                            ->prefix('Rp')
                                            ->default(0),

                                        Forms\Components\DatePicker::make('disbursement_3_date')
                                            ->label('Tanggal Pencairan'),
                                    ]),
                            ]),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('proposal.title')
                    ->label('Judul Penelitian')
                    ->searchable()
                    ->sortable()
                    ->limit(60)
                    ->tooltip(function (Tables\Columns\TextColumn $column): ?string {
                        $state = $column->getState();
                        return mb_strlen($state) > 60 ? $state : null;
                    }),

                Tables\Columns\TextColumn::make('proposal.ketua.name')
                    ->label('Ketua Peneliti')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('type')
                    ->label('Jenis')
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'hibah_internal' => 'Hibah Internal',
                        'mandiri' => 'Mandiri',
                        default => $state,
                    })
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'hibah_internal' => 'success',
                        'mandiri' => 'info',
                        default => 'gray',
                    }),

                Tables\Columns\TextColumn::make('contract_number')
                    ->label('No. Kontrak')
                    ->searchable()
                    ->copyable()
                    ->copyMessage('Nomor kontrak disalin!'),

                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'active' => 'warning',
                        'completed' => 'success',
                        'cancelled' => 'danger',
                        'overdue' => 'danger',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'active' => 'Aktif',
                        'completed' => 'Selesai',
                        'cancelled' => 'Dibatalkan',
                        'overdue' => 'Terlambat',
                        default => $state,
                    }),

                Tables\Columns\TextColumn::make('progress_percentage')
                    ->label('Progress')
                    ->suffix('%')
                    ->alignCenter()
                    ->sortable(),

                Tables\Columns\TextColumn::make('start_date')
                    ->label('Mulai')
                    ->date()
                    ->sortable(),

                Tables\Columns\TextColumn::make('end_date')
                    ->label('Selesai')
                    ->date()
                    ->sortable(),

                Tables\Columns\TextColumn::make('output_deadline')
                    ->label('Deadline Output')
                    ->date()
                    ->sortable()
                    ->color(fn ($record) => $record->isOverdue() ? 'danger' : 'gray'),

                Tables\Columns\IconColumn::make('output_submitted')
                    ->label('Output')
                    ->boolean()
                    ->trueIcon('heroicon-o-check-circle')
                    ->falseIcon('heroicon-o-x-circle'),

                Tables\Columns\IconColumn::make('seminar_completed')
                    ->label('Seminar')
                    ->boolean()
                    ->trueIcon('heroicon-o-check-circle')
                    ->falseIcon('heroicon-o-x-circle'),

                Tables\Columns\TextColumn::make('total_budget')
                    ->label('Total Anggaran')
                    ->getStateUsing(fn ($record) => 'Rp ' . number_format($record->getTotalBudget(), 0, ',', '.'))
                    ->sortable(query: function (Builder $query, string $direction): Builder {
                        return $query->orderBy(\DB::raw('fund_disbursement_1 + fund_disbursement_2 + fund_disbursement_3'), $direction);
                    })
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('disbursed_amount')
                    ->label('Dana Tercair')
                    ->getStateUsing(fn ($record) => 'Rp ' . number_format($record->getDisbursedAmount(), 0, ',', '.'))
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('type')
                    ->label('Jenis')
                    ->options([
                        'hibah_internal' => 'Hibah Internal',
                        'mandiri' => 'Mandiri',
                    ]),

                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'active' => 'Aktif',
                        'completed' => 'Selesai',
                        'cancelled' => 'Dibatalkan',
                        'overdue' => 'Terlambat',
                    ]),

                Tables\Filters\TernaryFilter::make('output_submitted')
                    ->label('Output Diserahkan'),

                Tables\Filters\TernaryFilter::make('seminar_completed')
                    ->label('Seminar Selesai'),

                Tables\Filters\Filter::make('overdue_output')
                    ->label('Output Terlambat')
                    ->query(fn (Builder $query): Builder =>
                        $query->where('output_deadline', '<', now())
                              ->where('output_submitted', false)
                    )
                    ->indicator('Output Terlambat'),

                Tables\Filters\Filter::make('current_year')
                    ->label('Tahun Ini')
                    ->query(fn (Builder $query): Builder =>
                        $query->whereYear('start_date', date('Y'))
                    )
                    ->indicator('Tahun ' . date('Y')),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),

                Tables\Actions\Action::make('disburse_next')
                    ->label('Cairkan Dana')
                    ->icon('heroicon-o-banknotes')
                    ->color('success')
                    ->visible(fn (Research $record): bool => $record->canDisburseNext())
                    ->requiresConfirmation()
                    ->modalHeading('Konfirmasi Pencairan Dana')
                    ->modalDescription(function (Research $record) {
                        if (!$record->disbursement_1_date) {
                            return 'Pencairan pertama (50% dari total anggaran)';
                        } elseif (!$record->disbursement_2_date) {
                            return 'Pencairan kedua (25% dari total anggaran) - Progress minimal 50%';
                        } else {
                            return 'Pencairan terakhir (25% dari total anggaran) - Output dan seminar harus selesai';
                        }
                    })
                    ->action(function (Research $record) {
                        if (!$record->disbursement_1_date) {
                            $record->update(['disbursement_1_date' => now()]);
                        } elseif (!$record->disbursement_2_date) {
                            $record->update(['disbursement_2_date' => now()]);
                        } else {
                            $record->update(['disbursement_3_date' => now()]);
                        }
                    }),

                Tables\Actions\Action::make('mark_overdue')
                    ->label('Tandai Terlambat')
                    ->icon('heroicon-o-exclamation-triangle')
                    ->color('danger')
                    ->visible(fn (Research $record): bool =>
                        $record->status === 'active' && $record->isOverdue()
                    )
                    ->requiresConfirmation()
                    ->action(fn (Research $record) => $record->update(['status' => 'overdue'])),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('created_at', 'desc')
            ->poll('60s'); // Auto refresh setiap 60 detik untuk monitoring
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
            'index' => Pages\ListResearch::route('/'),
            'create' => Pages\CreateResearch::route('/create'),
            'edit' => Pages\EditResearch::route('/{record}/edit'),
        ];
    }
}
