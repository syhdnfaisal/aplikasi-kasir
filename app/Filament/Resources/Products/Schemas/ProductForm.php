<?php

namespace App\Filament\Resources\Products\Schemas;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\SubCategory;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class ProductForm
{
    public static function generateSku(Get $get, Set $set): void
    {
        $brand = Brand::find($get('brand_id'));
        $category = Category::find($get('category_id'));
        $subcategory = SubCategory::find($get('subcategory_id'));

        if (!$category || !$subcategory || !$brand) {
            return;
        }

        //Ambil 3 Huruf Pertama
        $catCode = strtoupper(substr($category->name, 0, 3));
        $subCode = strtoupper(substr($subcategory->name, 0, 3));
        $brandCode = strtoupper(substr($brand->name, 0, 3));

        $lastSku = Product::where('category_id', $category->id)
            ->where('subcategory_id', $subcategory->id)
            ->where('brand_id', $brand->id)
            ->orderBy('id', 'desc')
            ->value('sku');

        $nextNumber = 1;
        if ($lastSku) {
            $parts = explode('-', $lastSku);
            $lastNumber = intval(end($parts));
            $nextNumber = $lastNumber + 1;
        }

        $sku = sprintf('%s-%s-%s-%03d', $catCode, $subCode, $brandCode, $nextNumber);
        $set('sku', $sku);
    }

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Group::make([
                    Section::make([
                        TextInput::make('name')
                            ->required()
                            ->maxLength(255)
                            ->columnSpanFull(),
                        TextInput::make('base_price')
                            ->numeric()
                            ->prefix('IDR'),
                        TextInput::make('price')
                            ->required()
                            ->numeric()
                            ->prefix('IDR'),
                        TextInput::make('stock')
                            ->required()
                            ->numeric(),
                        TextInput::make('sku'),
                        TextInput::make('barcode'),
                        Group::make([
                            Toggle::make('is_active')
                                ->required(),
                            Toggle::make('in_stock')
                                ->required(),
                        ]),
                        TextInput::make('unit')
                            ->maxLength(15),
                        RichEditor::make('description')
                            ->columnSpanFull(),
                    ])->columns(3)->description('Product Details'),
                ])->columnSpan(2),

                Section::make([
                    Select::make('brand_id')
                        ->relationship('brand', 'name', fn($query) => $query->where('is_active', true))
                        // ->searchable()
                        // ->preload()
                        ->reactive()
                        ->afterStateUpdated(function (Get $get, Set $set) {
                            static::generateSku($get, $set);
                        })
                        ->createOptionForm([
                            TextInput::make('name'),
                            FileUpload::make('image'),
                            Toggle::make('is_active'),
                        ]),
                    Select::make('category_id')
                        ->relationship('category', 'name', fn($query) => $query->where('is_active', true))
                        // ->searchable()
                        // ->preload()
                        ->reactive()
                        ->afterStateUpdated(function (Get $get, Set $set) {
                            static::generateSku($get, $set);
                        })
                        ->createOptionForm([
                            TextInput::make('name'),
                            FileUpload::make('image'),
                            Toggle::make('is_active'),
                        ]),
                    Select::make('subcategory_id')
                        ->label('Sub Category')
                        ->options(function (Get $get) {
                            $CategoryId = $get('category_id');

                            if (!$CategoryId) return [];

                            return SubCategory::where('category_id', $CategoryId)->pluck('name', 'id');
                        })
                        // ->searchable()
                        // ->preload()
                        ->reactive()
                        ->afterStateUpdated(function (Get $get, Set $set) {
                            static::generateSku($get, $set);
                        })
                        ->disabled(fn(callable $get) => $get('category_id') === null)
                        ->dehydrated()
                        ->createOptionForm([
                            Select::make('category_id')
                                ->options(Category::pluck('name', 'id')),
                            TextInput::make('name'),
                            FileUpload::make('image'),
                            Toggle::make('is_active'),
                        ])
                        ->createOptionUsing(function (array $data): int {
                            return SubCategory::create($data)->getKey('id');
                        }),
                    FileUpload::make('image')
                        ->image(),
                ])->columnSpan(1)->description('Association')

            ])->columns(3);
    }
}
