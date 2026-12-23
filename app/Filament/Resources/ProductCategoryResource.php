<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\AdminOnlyResource;
use App\Filament\Resources\ProductCategoryResource\Pages;
use App\Models\ProductCategory;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

class ProductCategoryResource extends Resource
{
    use AdminOnlyResource;

    protected static ?string $model = ProductCategory::class;

    protected static ?string $navigationIcon = 'heroicon-o-tag';

    protected static ?int $navigationSort = 20;

    public static function getNavigationGroup(): ?string
    {
        return 'المنتجات والأسعار';
    }

    public static function getNavigationLabel(): string
    {
        return 'تصنيفات المنتجات';
    }

    public static function getModelLabel(): string
    {
        return 'تصنيف منتج';
    }

    public static function getPluralModelLabel(): string
    {
        return 'تصنيفات المنتجات';
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make(__('Category'))
                ->icon('heroicon-o-squares-2x2')
                ->collapsible()
                ->columns(12)
                ->schema([
                    Forms\Components\TextInput::make('slug')
                        ->label(__('Slug'))
                        ->required()
                        ->unique(ignoreRecord: true)
                        ->maxLength(190)
                        ->columnSpan(4),

                    Forms\Components\Select::make('parent_id')
                        ->label(__('Parent Category'))
                        ->native(false)
                        ->searchable()
                        ->preload()
                        ->placeholder(__('Root (no parent)'))
                        ->relationship(
                            name: 'parent',
                            titleAttribute: 'slug',
                            ignoreRecord: true,
                            modifyQueryUsing: fn (Builder $query) => $query->with('translations'),
                        )
                        ->getOptionLabelFromRecordUsing(fn (ProductCategory $rec) => $rec->name ?? $rec->slug)
                        ->rules([
                            'nullable',
                            Rule::exists('product_categories', 'id'),
                        ])
                        ->helperText(__('Leave empty to make this a root category. Cyclic parents are blocked on save.'))
                        ->columnSpan(4),

                    Forms\Components\FileUpload::make('image')
                        ->label(__('Image'))
                        ->disk('public')
                        ->directory('categories')
                        ->image()
                        ->imageEditor()
                        ->openable()
                        ->downloadable()
                        ->helperText('صورة بطاقة النظام في التطبيق. النظام الذهبي: ارفع صورة واضحة هنا — بدون ملف يُرجع API‏ image_url = null.')
                        ->columnSpan(4),

                    Forms\Components\Toggle::make('is_visible')
                        ->label('ظاهر في التطبيق')
                        ->helperText('أوقف التشغيل لإخفاء التصنيف مؤقتاً من التطبيق والموقع. مفيد لو التصنيف فاضي أو مش عايز يظهر دلوقتي.')
                        ->default(true)
                        ->inline(false)
                        ->columnSpan(4),

                    Forms\Components\TagsInput::make('tag_names')
                        ->label('وسوم التصنيف (أسماء سريعة)')
                        ->placeholder('اكتب وسمًا ثم Enter')
                        ->helperText('لإضافة الاسم فقط. لرفع/تغيير صورة التاج: من القائمة الجانبية ← المنتجات ← «صوره التاجات».')
                        ->splitKeys(['Tab', ','])
                        ->reorderable()
                        ->columnSpanFull(),

                    Forms\Components\Tabs::make(__('Translations'))
                        ->columnSpanFull()
                        ->tabs([
                            Forms\Components\Tabs\Tab::make('English')->schema([
                                Forms\Components\TextInput::make('name_en')
                                    ->label(__('Name (EN)'))
                                    ->required()
                                    ->maxLength(255),
                                Forms\Components\Textarea::make('description_en')
                                    ->label(__('Description (EN)'))
                                    ->rows(5)
                                    ->columnSpanFull(),
                            ]),
                            Forms\Components\Tabs\Tab::make('العربية')->schema([
                                Forms\Components\TextInput::make('name_ar')
                                    ->label(__('Name (AR)'))
                                    ->required()
                                    ->maxLength(255)
                                    ->extraAttributes(['dir' => 'rtl']),
                                Forms\Components\Textarea::make('description_ar')
                                    ->label('وصف قصير (AR) — يظهر في التطبيق')
                                    ->helperText('يُرسل كـ short_description في API الأقسام/الأنظمة (≈ سطر واحد).')
                                    ->rows(3)
                                    ->columnSpanFull()
                                    ->extraAttributes(['dir' => 'rtl']),
                            ]),
                        ]),
                ]),
        ])->columns(12);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('slug')
            ->heading(__('Product Categories'))
            ->columns([
                Tables\Columns\ImageColumn::make('image_thumb')
                    ->label(__('Image'))
                    ->getStateUsing(fn ($record) => $record->image_thumb ?: $record->image)
                    ->disk('public')
                    ->square()
                    ->size(56)
                    ->extraImgAttributes(['loading' => 'lazy', 'decoding' => 'async']),

                Tables\Columns\TextColumn::make('slug')
                    ->label(__('Slug'))
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('parent.name')
                    ->label(__('Parent'))
                    ->formatStateUsing(fn ($state) => $state ?: __('Root'))
                    ->badge()
                    ->toggleable(),

                // اسم بحسب اللغة الحالية (أو يظهر الـ slug لو مفيش ترجمة)
                Tables\Columns\TextColumn::make('name_current')
                    ->label(__('Name'))
                    ->state(fn (ProductCategory $record) => $record->name ?? $record->slug)
                    ->searchable(query: function (Builder $query, string $search) {
                        $query->where('slug', 'like', "%{$search}%")
                            ->orWhereHas('translations', fn ($q) => $q->where('name', 'like', "%{$search}%")
                                ->orWhere('description', 'like', "%{$search}%")
                            );
                    })
                    ->sortable()
                    ->wrap(),

                Tables\Columns\TextColumn::make('products_count')
                    ->label(__('Products'))
                    ->counts('products')
                    ->sortable()
                    ->badge()
                    ->color(fn ($state) => ((int) $state) === 0 ? 'warning' : 'info'),

                Tables\Columns\ToggleColumn::make('is_visible')
                    ->label('ظاهر في التطبيق')
                    ->onColor('success')
                    ->offColor('danger'),

                Tables\Columns\TextColumn::make('tags_count')
                    ->label('وسوم')
                    ->counts('tags')
                    ->badge()
                    ->color('gray'),

                Tables\Columns\TextColumn::make('updated_at')
                    ->label(__('Updated at'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('parent_id')
                    ->label(__('Parent'))
                    ->relationship(
                        'parent',
                        'slug',
                        fn (Builder $query) => $query->with('translations'),
                    )
                    ->getOptionLabelFromRecordUsing(fn (ProductCategory $rec) => $rec->name ?? $rec->slug),

                Tables\Filters\TernaryFilter::make('is_root')
                    ->label(__('Root only'))
                    ->nullable()
                    ->queries(
                        true: fn (Builder $q) => $q->whereNull('parent_id'),
                        false: fn (Builder $q) => $q->whereNotNull('parent_id'),
                        blank: fn (Builder $q) => $q
                    ),

                Tables\Filters\TernaryFilter::make('is_visible')
                    ->label('ظاهر في التطبيق')
                    ->trueLabel('ظاهر')
                    ->falseLabel('مخفي')
                    ->nullable(),
            ])
            ->defaultSort('updated_at', 'desc')
            ->actions([
                Tables\Actions\ActionGroup::make([
                    Tables\Actions\EditAction::make(),
                    Tables\Actions\ViewAction::make(),
                    Tables\Actions\DeleteAction::make()
                        ->requiresConfirmation()
                        ->disabled(fn (Model $record) => $record->children()->exists())
                        ->tooltip(fn (Model $record) => $record->children()->exists()
                            ? __('Cannot delete a category that has children.')
                            : null
                        ),
                ])->icon('heroicon-o-ellipsis-horizontal'),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->emptyStateIcon('heroicon-o-tag')
            ->emptyStateHeading(__('No categories yet'))
            ->emptyStateDescription(__('Create your first product category to get started.'))
            ->emptyStateActions([
                Tables\Actions\CreateAction::make()->label(__('Create Category')),
            ]);
    }

    /** التوقيع الصحيح */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with(['translations', 'parent.translations'])
            ->withCount(['products', 'tags']); // يعتمد على FK الصحيح في علاقة products() بالموديل
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListProductCategories::route('/'),
            'create' => Pages\CreateProductCategory::route('/create'),
            'edit' => Pages\EditProductCategory::route('/{record}/edit'),
        ];
    }
}
