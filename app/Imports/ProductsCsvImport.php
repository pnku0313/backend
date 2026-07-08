<?php

namespace App\Imports;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ProductColor;
use App\Models\ProductSize;
use Illuminate\Support\Collection;
use App\Models\FabricType;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Concerns\ToCollection;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;

class ProductsCsvImport implements ToCollection
{
    protected $errors = [];
    protected $importedProducts = 0;
    protected $importedVariants = 0;
    protected $productCache = [];
    protected $validatedProducts = []; // track validated status per article_code
	protected $firstVariantStatus = [];

    public function collection(Collection $rows)
    {
        if ($rows->isEmpty()) return;

        $dataRows = $rows->skip(1)->values();

        $lastArticleCode = null;
        $lastProductName = null;
        $lastColorName   = null;
        $lastSku         = null;
        $lastMrp         = null;
        $lastStatus      = null;
        $lastQuantity    = null;
		        $lastFabricName = null;


        foreach ($dataRows as $index => $row) {
            $rowNumber = $index + 2; // account for header row

            // read raw cols
            $rawArticleCode = $this->safeGet($row, 1);
            $rawProductName = $this->safeGet($row, 2);
            $rawColorName   = $this->safeGet($row, 3);
            $rawSizeName    = $this->safeGet($row, 4);
            $rawSku         = $this->safeGet($row, 5);
			 $rawFabricName = $this->safeGet($row, 6);
            $rawMrp         = $this->safeGet($row, 8);
            $rawQuantity    = $this->safeGet($row, 9);
            $rawStatus      = $this->safeGet($row, 10);

            // carry forward values if empty
            if (!empty($rawArticleCode)) $lastArticleCode = $rawArticleCode;
            if (!empty($rawProductName)) $lastProductName = $rawProductName;
            if (!empty($rawColorName))   $lastColorName   = $rawColorName;
            if (!empty($rawSku))         $lastSku         = $rawSku;
            
            if (!empty($rawMrp))         $lastMrp         = $rawMrp;
            if (!empty($rawStatus))      $lastStatus      = $rawStatus;
            if (!empty($rawQuantity))    $lastQuantity    = $rawQuantity;
			            if (!empty($rawFabricName)) $lastFabricName = $rawFabricName;


            // final row data (carried forward or raw if present)
            $articleCode = $lastArticleCode;
            $productName = $lastProductName;
            $colorName   = $lastColorName;
            $sizeName    = $rawSizeName;
            $sku         = $lastSku; // FIX: now we always carry forward SKU
            $mrp         = $lastMrp;
            $quantity    = $lastQuantity;
            $status      = $lastStatus;
			            $fabricName = $lastFabricName;



            $rowData = [
                'article_code' => $articleCode,
                'product_name' => $productName,
                'color_name'   => $colorName,
                'size_name'    => $sizeName,
                'sku'          => $sku,
                'mrp'          => $mrp,
                'quantity'     => $quantity,
                'status'       => $status,
				 'fabric_name'  => $fabricName,
            ];

            if (empty($articleCode)) {
                $this->errors[] = [
                    'row' => $rowNumber,
                    'errors' => ['The article_code field is required.'],
                    'data' => $rowData
                ];
                continue;
            }

            /**
             * 1. Validate product-level fields only once per article_code
             */
            if (!isset($this->validatedProducts[$articleCode])) {
                $productValidator = Validator::make($rowData, [
                    'article_code' => 'required|string|max:255',
                    'product_name' => 'required|string|max:500',
                    'mrp'          => 'required|numeric',
                ]);

                if ($productValidator->fails()) {
                    $this->errors[] = [
                        'row' => $rowNumber,
                        'errors' => $productValidator->errors()->all(),
                        'data' => $rowData
                    ];
                    $this->validatedProducts[$articleCode] = false;
                    continue; // skip entire product if invalid
                }

                $this->validatedProducts[$articleCode] = true;
            }

            // if product failed validation earlier → skip variant rows silently
            if ($this->validatedProducts[$articleCode] === false) {
                continue;
            }

            /**
             * 2. Variant-level validation (per row)
             */
            $variantValidator = Validator::make($rowData, [
                'sku'       => 'required|string|max:255',
                'size_name' => 'nullable|string|max:255',
            ], [
                'sku.required' => 'The sku field is required for variant.',
            ]);

            if ($variantValidator->fails()) {
                $this->errors[] = [
                    'row' => $rowNumber,
                    'errors' => $variantValidator->errors()->all(),
                    'data' => $rowData
                ];
                continue;
            }

            /**
             * 3. Save to DB (wrapped in transaction)
             */
            DB::beginTransaction();
            try {
                // product caching
                if (isset($this->productCache[$articleCode])) {
                    $product = $this->productCache[$articleCode];
                } else {
					$fabricId = null;
                    if (!empty($fabricName)) {
							$fabric = FabricType::firstOrCreate(
								['name' => $fabricName],
								[
									'slug' => Str::slug($fabricName),
									'status' => 1, // optional, default active
								]
							);

                        $fabricId = $fabric->id;
                    }
                    $product = Product::firstOrCreate(
                        ['article_code' => $articleCode],
                        [
                            'name' => $productName,
                            'slug' => Str::slug($articleCode . ' ' . $productName),
                            'sku' => $articleCode,
                            'price' => (float)$mrp,
                            'selling_price' => (float)$mrp,
                            'cost_price' => (float)$mrp,
							'fabric_id'     => $fabricId,
                            'stock' => 0,
                            'status' => strtolower($status ?? '') === 'in stock' ? 1 : 0,
                        ]
                    );
                    if ($product->wasRecentlyCreated) {
                        $this->importedProducts++;
                    }
                    $this->productCache[$articleCode] = $product;
                }

                // handle color
                $color = ProductColor::firstOrCreate(['name' => $colorName]);
                $colorId = $color->id;

                // handle size (nullable)
                $sizeId = null;
                if (!empty($sizeName)) {
                    $size = ProductSize::firstOrCreate(['name' => $sizeName]);
                    $sizeId = $size->id;
                }
				
				if (empty($sku) || empty($colorId) || empty($sizeId)) {
					DB::commit(); // commit product creation if it was new
					continue;
				}
				
				if (!isset($this->firstVariantStatus[$product->id])) {
    $variantStatus = 1; // first variant
    $this->firstVariantStatus[$product->id] = true;
} else {
    $variantStatus = 0; // subsequent variants
}

                // create/update variant
                $variantData = [
                    'product_id' => $product->id,
                    'color_id'   => $colorId,
                    'size_id'    => $sizeId,
                    'stock'      => is_numeric($quantity) ? (int)$quantity : 0,
                    'sku'        => $sku,
                    'status'     => $variantStatus,
                ];

                $existingVariant = ProductVariant::where('sku', $sku)
                    ->where('size_id', $sizeId)
                    ->first();

                if ($existingVariant) {
                    $existingVariant->update($variantData);
                } else {
                    ProductVariant::create($variantData);
                    $this->importedVariants++;
                }

                // update stock summary
                $product->stock = ProductVariant::where('product_id', $product->id)->sum('stock');
                $product->save();

                DB::commit();
            } catch (\Throwable $e) {
                DB::rollBack();
                $this->errors[] = [
                    'row' => $rowNumber,
                    'errors' => ['Exception: ' . $e->getMessage()],
                    'data' => $rowData
                ];
            }
        }
    }

    protected function safeGet($row, $index)
    {
        return isset($row[$index]) ? trim((string)$row[$index]) : null;
    }

    public function getErrors() { return $this->errors; }
    public function getImportedProductsCount() { return $this->importedProducts; }
    public function getImportedVariantsCount() { return $this->importedVariants; }
}
