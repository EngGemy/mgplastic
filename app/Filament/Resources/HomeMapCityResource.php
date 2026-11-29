<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\AdminOnlyResource;
use App\Filament\Resources\HomeMapCityResource\Pages;
use App\Models\HomeMapCity;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class HomeMapCityResource extends Resource
{
    use AdminOnlyResource;

    protected static ?string $model = HomeMapCity::class;

    protected static ?string $navigationIcon = 'heroicon-o-map-pin';

    protected static ?int $navigationSort = 51;

    public static function getNavigationGroup(): ?string
    {
        return 'الموقع والمحتوى';
    }

    public static function getNavigationLabel(): string
    {
        return 'مدن الخريطة';
    }

    public static function getModelLabel(): string
    {
        return 'مدينة';
    }

    public static function getPluralModelLabel(): string
    {
        return 'مدن الخريطة';
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('المدينة')
                ->description('تظهر على خريطة ليبيا في الصفحة الرئيسية. المدينة الأولى بالترتيب هي نقطة انطلاق الخطوط (المقر الرئيسي).')
                ->icon('heroicon-o-map-pin')
                ->columns(12)
                ->schema([
                    Forms\Components\TextInput::make('name')->label('اسم المدينة')->required()->maxLength(80)->columnSpan(4),
                    Forms\Components\TextInput::make('kind')->label('التصنيف (المقر، المنطقة…)')->maxLength(120)->columnSpan(4),
                    Forms\Components\TextInput::make('sort_order')->label('الترتيب')->numeric()->default(0)->columnSpan(2),
                    Forms\Components\Toggle::make('is_active')->label('نشطة')->default(true)->inline(false)->columnSpan(2),
                    Forms\Components\Textarea::make('text')->label('نص البطاقة')->rows(3)
                        ->helperText('اتركه فارغًا لاستخدام النص الافتراضي لكل المدن.')
                        ->columnSpanFull(),
                    Forms\Components\TextInput::make('lng')->label('خط الطول')->numeric()->required()->minValue(9)->maxValue(25.2)->columnSpan(3),
                    Forms\Components\TextInput::make('lat')->label('خط العرض')->numeric()->required()->minValue(19.5)->maxValue(33.5)->columnSpan(3),
                    Forms\Components\Toggle::make('is_hub')->label('مركز رئيسي (اسم أكبر)')->inline(false)->columnSpan(3),
                    Forms\Components\Toggle::make('is_small')->label('صغيرة (الاسم عند الاختيار فقط)')->inline(false)->columnSpan(3),
                ]),
            Forms\Components\Section::make('موضع الاسم على الخريطة')
                ->description('اختياري — لتفادي تداخل أسماء المدن المتقاربة.')
                ->collapsed()
                ->columns(3)
                ->schema([
                    Forms\Components\Select::make('anchor')->label('المحاذاة')->options([
                        'start' => 'بداية', 'middle' => 'وسط', 'end' => 'نهاية',
                    ])->native(false)->placeholder('افتراضي'),
                    Forms\Components\TextInput::make('dx')->label('إزاحة أفقية')->numeric(),
                    Forms\Components\TextInput::make('dy')->label('إزاحة رأسية')->numeric(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')->label('المدينة')->searchable()->weight('bold'),
                Tables\Columns\TextColumn::make('kind')->label('التصنيف')->toggleable(),
                Tables\Columns\TextColumn::make('lng')->label('الطول')->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('lat')->label('العرض')->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\IconColumn::make('is_hub')->label('مركز')->boolean(),
                Tables\Columns\ToggleColumn::make('is_active')->label('نشطة'),
                Tables\Columns\TextColumn::make('sort_order')->label('الترتيب')->sortable(),
            ])
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->actions([
                Tables\Actions\EditAction::make()->label('تعديل'),
                Tables\Actions\DeleteAction::make()->label('حذف'),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make()->label('حذف المحدد'),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListHomeMapCities::route('/'),
            'create' => Pages\CreateHomeMapCity::route('/create'),
            'edit' => Pages\EditHomeMapCity::route('/{record}/edit'),
        ];
    }
}
