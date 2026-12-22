<?php

declare(strict_types=1);

namespace App\Filament\Resources\Usuarios;

use App\Enums\Rol;
use App\Filament\Resources\Usuarios\Pages\ListUsuarios;
use App\Models\User;
use BackedEnum;
use Closure;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Enums\IconPosition;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Las cuentas del sitio y sus roles. Solo un Admin entra al panel, así que aquí
 * se decide quién administra.
 */
class UsuariosResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static ?string $slug = 'usuarios';

    protected static ?string $navigationLabel = 'Usuarios';

    protected static ?string $modelLabel = 'usuario';

    protected static ?string $pluralModelLabel = 'usuarios';

    protected static ?int $navigationSort = 90;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Nombre')->required()->maxLength(255),
            TextInput::make('apellido')->label('Apellido')->maxLength(255),
            TextInput::make('email')->label('Correo')->email()->required()->maxLength(255)->unique(ignoreRecord: true),
            TextInput::make('password')
                ->label('Contraseña')
                ->password()
                ->minLength(8)
                ->required(fn (string $operation): bool => $operation === 'create')
                ->dehydrated(fn (?string $state): bool => filled($state))
                ->helperText('Al editar, déjala vacía para no cambiarla.'),
            CheckboxList::make('roles')
                ->label('Roles')
                ->relationship('roles', 'name')
                ->getOptionLabelFromRecordUsing(fn ($record): string => Rol::from($record->name)->etiqueta())
                // A nadie se le quita su propio Admin: se quedaría sin panel.
                ->disableOptionWhen(fn (string $label, ?User $record): bool => $label === Rol::Admin->etiqueta() && $record?->is(auth()->user()) === true)
                ->saveRelationshipsUsing(function (User $record, ?array $state): void {
                    $record->roles()->sync($state ?? []);

                    if ($record->is(auth()->user())) {
                        $record->assignRole(Rol::Admin->value);
                    }

                    $record->forgetCachedPermissions();
                }),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('roles'))
            ->columns([
                TextColumn::make('name')
                    ->label('Nombre')
                    ->formatStateUsing(fn (User $record): string => $record->nombreCompleto())
                    ->searchable(['name', 'apellido'])
                    ->sortable()
                    ->wrap(),
                self::conVerificacion(
                    TextColumn::make('email')->label('Correo')->searchable()->wrap()
                        // Un correo largo se parte antes que ensanchar la tabla.
                        ->extraCellAttributes(['style' => 'overflow-wrap: anywhere']),
                    fn (User $u): bool => $u->correoVerificado(),
                ),
                self::conVerificacion(
                    TextColumn::make('telefono')->label('Celular')->placeholder('—'),
                    fn (User $u): bool => $u->telefonoVerificado(),
                ),
                TextColumn::make('roles.name')
                    ->label('Roles')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => Rol::from($state)->etiqueta())
                    // Uno bajo otro: varios roles no ensanchan la tabla.
                    ->listWithLineBreaks()
                    ->placeholder('Sin rol'),
            ])
            ->filters([
                SelectFilter::make('rol')
                    ->label('Rol')
                    ->options(collect(Rol::cases())->mapWithKeys(fn (Rol $r): array => [$r->value => $r->etiqueta()])->all())
                    ->query(fn (Builder $query, array $data): Builder => filled($data['value']) ? $query->role($data['value']) : $query),
            ])
            ->defaultSort('name')
            // En pantallas angostas cada cuenta es una tarjeta, sin scroll horizontal.
            ->stackedOnMobile()
            ->recordActions([EditAction::make()->iconButton()->tooltip('Editar')]);
    }

    /** Un icono después del dato dice si la persona lo confirmó. */
    private static function conVerificacion(TextColumn $columna, Closure $verificado): TextColumn
    {
        return $columna
            ->icon(fn (User $record): Heroicon => $verificado($record) ? Heroicon::OutlinedCheckCircle : Heroicon::OutlinedXCircle)
            ->iconPosition(IconPosition::After)
            ->iconColor(fn (User $record): string => $verificado($record) ? 'success' : 'danger')
            ->tooltip(fn (User $record, ?string $state): ?string => match (true) {
                blank($state) => null,
                $verificado($record) => 'Verificado',
                default => 'Sin verificar',
            });
    }

    public static function getPages(): array
    {
        return ['index' => ListUsuarios::route('/')];
    }
}
