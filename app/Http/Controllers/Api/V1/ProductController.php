<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Carbon\Carbon;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductSubCategory;
use App\Models\ChildCategory;
use App\Models\ProductVariant;
use App\Models\ProductColor;
use App\Models\ProductSize;
use Illuminate\Support\Facades\DB;
use App\Models\Brand;
use App\Models\Discount;
use App\Models\Season;
use App\Models\FabricType;
use App\Models\ProductWishlist;
use App\Models\Cart;
use App\Models\ProductTag;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Hash;
use Intervention\Image\Facades\Image;
use Illuminate\Support\Facades\Validator;
use App\Http\Resources\ProductCollection;
use App\Http\Resources\ProductDetailCollection;
class ProductController extends Controller
{
    /**
     * Display a listing of the resource.
     */
	public function index(Request $request)
	{
		$search   = $request->get('search');
		$sortBy   = $request->get('sortBy', 'id');
		$sortDir  = $request->get('sortDir', 'desc');
		$perPage  = (int) $request->get('perPage', 20);

		$query = Product::with([
			'headCategories:id,name',
			'parentCategories:id,name',
			'childCategories:id,name'
		]);

		if (!empty($search)) {
			$query->where(function ($q) use ($search) {
				$q->where('name', 'like', "%{$search}%")
				->orWhere('price', 'like', "%{$search}%");
			});
		}

		$products = $query->orderBy($sortBy, $sortDir)->paginate($perPage);
		return new ProductCollection($products);
	}


    /**
     * Show the form for creating a new resource.
     */
    public function create(){
        $categories = ProductCategory::pluck('name','id')->toArray();
        $new_categories = ProductCategory::select('name','id')->get()->toArray();
		$sub_catgegories = ProductSubCategory::select('id', 'name', 'product_category_id')
		->get()
		->toArray();
		$related_products = Product::select('name','id')->get()->toArray();
		$product_tags = ProductTag::where('status', true)->pluck('name','id')->toArray();
		$product_new_tags = ProductTag::select('name','id')->where('status', true)
		->get()->toArray();
		$child_catgegories = ChildCategory::select('id', 'name', 'product_category_id','product_subcategory_id')
		->get()
		->toArray();
		$product_colors = ProductColor::select('name','id','hexa_code','hexa_code_2')->where('status', true)->get()->toArray();
		$product_sizes = ProductSize::select('name','id')->where('status', true)->get()->toArray();
		$seasons = Season::where('is_active', true)
				->pluck('name', 'id')
				->toArray();
		$fabric_types = FabricType::where('status', true)->pluck('name','id')->toArray();
		$discounts = Discount::select('amount','id')->where('active', true)->get()->toArray();
		$brands = Brand::where('is_active', true)->pluck('brand_name','id')->toArray();
		return response()->json([
			'status' => 201,
			'success' => true,
			'categories' => $categories,
			'new_categories' => $new_categories,
			'sub_catgegories' => $sub_catgegories,
			'product_tags' => $product_tags,
			'product_new_tags' => $product_new_tags,
			'child_catgegories' => $child_catgegories,
			'product_colors' => $product_colors,
			'product_sizes' => $product_sizes,
			'seasons' => $seasons,
			'fabric_types' => $fabric_types,
			'discounts' => $discounts,
			'brands' => $brands,
			'related_products' => $related_products
		]);
		
    }

    /**
     * Store a newly created resource in storage.
     */
	public function store(Request $request){
		
		$messages = [
			'name.required' => 'Product name is required.',
			'slug.unique' => 'The slug must be unique.',
			'price.numeric' => 'Price must be a valid number.',
			'default_image.image' => 'Default image must be a valid image file.',
		];

		$rules = [
			'name' => 'required|string|max:255',
			'slug' => 'nullable|string|max:255|unique:products,slug',
			'short_description' => 'nullable|string|max:500',
			'description' => 'nullable|string',
			'price' => 'nullable|numeric',
			'stock' => 'nullable|integer',
			'weight' => 'nullable|numeric',
			'length' => 'nullable|numeric',
			'width' => 'nullable|numeric',
			'height' => 'nullable|numeric',
			'status' => 'nullable|boolean',
			'new' => 'nullable|boolean',
			'featured' => 'nullable|boolean',
			'top_selling' => 'nullable|boolean',
			'sale' => 'nullable|boolean',
			'video_url' => 'nullable|url',
			'meta_title' => 'nullable|string|max:255',
			'meta_description' => 'nullable|string|max:500',
			'meta_keywords' => 'nullable|string|max:500',
			'sku' => 'nullable|string|max:255',
			'hsn' => 'nullable|string|max:255',
			'cost_price' => 'nullable|numeric',
			'selling_price' => 'nullable|numeric',
			'discount_id' => 'nullable|numeric',
			'gst' => 'nullable|numeric',
			'season_id' => 'nullable|exists:seasons,id',
			'fabric_id' => 'nullable|exists:fabric_types,id',
			'brand_id' => 'nullable|exists:brands,id',
			'default_image' => 'nullable',

			// Multiple images
			'images' => 'nullable|array',
			'images.*' => 'nullable',

			// Relations
			'tags' => 'nullable|array',
			'tags.*' => 'exists:product_tags,id',
			'head_categories' => 'nullable|array',
			'head_categories.*' => 'exists:product_categories,id',
			'parent_categories' => 'nullable|array',
			'parent_categories.*' => 'exists:product_sub_categories,id',
			'child_categories' => 'nullable|array',
			'child_categories.*' => 'exists:child_categories,id',
			'gst_type'  => 'nullable|in:include,exclude',
			'related_product' => 'nullable|array',
			'related_product.*' => 'exists:products,id',

			// Variants
			'variants' => 'nullable|array',
		];

		$validator = Validator::make($request->all(), $rules, $messages);

		if ($validator->fails()) {
			return response()->json([
				'message' => implode(' ', $validator->errors()->all()),
				'status' => 422,
				'success' => false,
			]);
		}

		$product = new Product();

		if ($request->hasFile('default_image')) {
			$product->default_image = $this->resizeAndSaveImage($request->file('default_image'), 'products');
		} elseif ($request->filled('default_image') && Str::startsWith($request->default_image, 'data:image')) {
			$product->default_image = $this->resizeAndSaveBase64($request->default_image, 'products');
		}

		$product->fill([
			'name' => $request->name,
			'slug' => $request->slug ?? Str::slug($request->name),
			'short_description' => $request->short_description,
			'description' => $request->description,
			'price' => $request->price,
			'stock' => $request->stock,
			'weight' => $request->weight ?? 0,
			'length' => $request->length ?? 0,
			'width' => $request->width ?? 0,
			'height' => $request->height ?? 0,
			'status' => $request->status ?? 0,
			'new' => $request->new ?? 0,
			'featured' => $request->featured ?? 0,
			'top_selling' => $request->top_selling ?? 0,
			'sale' => $request->sale ?? 0,
			'video_url' => $request->video_url,
			'meta_title' => $request->meta_title,
			'meta_description' => $request->meta_description,
			'meta_keywords' => $request->meta_keywords,
			'sku' => $request->sku,
			'hsn' => $request->hsn,
			'cost_price' => $request->cost_price,
			'selling_price' => $request->selling_price,
			'discount_id' => $request->discount_id,
			'gst' => $request->gst,
			'gst_type' => $request->gst_type,
			'season_id' => $request->season_id,
			'fabric_id' => $request->fabric_id,
			'brand_id' => $request->brand_id,
			'color_ids' => $request->color_ids ? json_encode($request->color_ids) : null,
			'size_ids'  => $request->size_ids ? json_encode($request->size_ids) : null,
		]);

		$product->save();

		$product->tags()->sync($request->tags ?? []);
		$product->headCategories()->sync($request->head_categories ?? []);
		$product->parentCategories()->sync($request->parent_categories ?? []);
		$product->childCategories()->sync($request->child_categories ?? []);
		$product->relatedProducts()->sync($request->related_product ?? []);

		// ✅ Multiple Images (optional)
		$imagePaths = [];
		if ($request->hasFile('images')) {
			foreach ($request->images as $image) {
				if ($image instanceof \Illuminate\Http\UploadedFile) {
					$imagePaths[] = $this->resizeAndSaveImage($image, 'products');
				} elseif (is_string($image) && Str::startsWith($image, 'data:image')) {
					$imagePaths[] = $this->resizeAndSaveBase64($image, 'products');
				}
			}
		}
		if (!empty($imagePaths)) {
			$product->images = json_encode($imagePaths);
			$product->save();

			foreach ($imagePaths as $key => $path) {
				
				$altText = pathinfo($path, PATHINFO_FILENAME); // use $path instead of $file

				$product->images()->create([
					'image_path' => $path,
					'alt_text'   => $altText,  // auto from file name
					'is_primary' => ($key === 0) ? 1 : 0,
				]);
			}
		}

		
		if ($request->filled('variants')) {
			DB::transaction(function () use ($request, $product) {
				$receivedIds = [];
				// Group all variants by color_id
				$variantsByColor = collect($request->variants)->groupBy('color_id');

				foreach ($variantsByColor as $colorId => $variants) {
					$firstVariant = $variants->first();

					// Process images: UploadedFile, base64, or URL
					$variantImages = collect($firstVariant['images'] ?? [])
						->map(function ($img) {
						if ($img instanceof \Illuminate\Http\UploadedFile) {
							return $this->resizeAndSaveImage($img, 'product_variants');
						}
						if (\Illuminate\Support\Str::startsWith($img, 'data:image')) {
							return $this->resizeAndSaveBase64($img, 'product_variants');
						}
						if (filter_var($img, FILTER_VALIDATE_URL)) {
							return $img; // store URL directly
						}
						return null;
					})
					->filter() // remove nulls
					->values();

					// Create or update each size variant
					foreach ($variants as $variant) {
						$variantModel = $product->variants()->updateOrCreate(
							[
								'color_id' => $colorId,
								'size_id'  => $variant['size_id'],
							],
							[
								'stock' => $variant['stock'] ?? 0,
								'sku'   => $variant['sku'] ?? null,
							]
						);

						$receivedIds[] = $variantModel->id;

						// ✅ Always delete old images first
						if ($variantModel->images()->exists()) {
							foreach ($variantModel->images as $oldImage) {
								$oldPath = storage_path('app/public/' . $oldImage->image);
								if (file_exists($oldPath)) {
									@unlink($oldPath);
								}
								$oldImage->delete();
							}
						}

						// ✅ Only insert if we really have new images
						if ($variantImages->count() > 0) {
							$variantModel->images()->createMany(
								$variantImages->map(fn($path, $i) => [
									'image'      => $path,
									'is_default' => $i === 0 ? 1 : 0,
									'color_id'   => $variant['color_id'],
									'size_id'    => $variant['size_id'],
								])->all()
							);
						}
					}
				}

				// Remove variants not in request
				$product->variants()
				->whereNotIn('id', $receivedIds)
				->each(function ($variant) {
					foreach ($variant->images as $oldImage) {
						$oldPath = storage_path('app/public/' . $oldImage->image);
						if (file_exists($oldPath)) {
							@unlink($oldPath);
						}
						$oldImage->delete();
					}
					$variant->delete();
				});
			});
		}

		if ($request->default_color && $request->default_size) {

			$defaultVariant = ProductVariant::where('product_id', $product->id)
											->where('color_id', $request->default_color)
											->where('size_id', $request->default_size)
											->first();

			if ($defaultVariant) {
				$defaultVariant->status = 1;
				$defaultVariant->save();
			}
		}


		return response()->json([
			'message' => 'Product created successfully.',
			'status' => 201,
			'success' => true,
			'data' => $product->load([
				'tags', 'headCategories', 'parentCategories', 'childCategories', 'relatedProducts', 'variants'
			]),
		]);
	}


	
	// protected function resizeAndSaveImage($file, $folder)
	// {
	// 	$extension = strtolower($file->getClientOriginalExtension());

	// 	// Direct save for WebP
	// 	if ($extension === 'webp') {
	// 		$filename = $file->getClientOriginalName();
	// 		$file->storeAs($folder, $filename, 'public'); // store in storage/app/public
	// 		return $folder . '/' . $filename; // relative path without 'storage/' prefix
	// 	}

	// 	// Resize other formats
	// 	$image = Image::make($file)
	// 		->resize(1200, 1600, function ($constraint) {
	// 			$constraint->aspectRatio();
	// 			$constraint->upsize();
	// 		})
	// 		->encode($extension, 85);

	// 	$filename = $folder . '/' . Str::uuid() . '.' . $extension;
	// 	Storage::disk('public')->put($filename, (string) $image);
	// 	return $filename; // relative path without 'storage/' prefix
	// }
	protected function resizeAndSaveImage($file, $folder)
	{
		$extension = 'webp';

		$image = Image::make($file)
			->resize(1200, 1600, function ($constraint) {
				$constraint->aspectRatio();
				$constraint->upsize();
			})
			->encode('webp', 85);

		$filename = uniqid() . '.webp';

		$destination = public_path("storage/{$folder}");

		if (!file_exists($destination)) {
			mkdir($destination, 0755, true);
		}

		file_put_contents(
			$destination . '/' . $filename,
			(string) $image
		);

		return "{$folder}/{$filename}";
	}

	// protected function resizeAndSaveBase64($base64Image, $folder, $uploadedFile = null){
	// 	if (!is_string($base64Image) || !preg_match('/^data:image\/(\w+);base64,/', $base64Image)) {
	// 		throw new \Exception('Invalid image input');
	// 	}

	// 	$imageData = preg_replace('/^data:image\/\w+;base64,/', '', $base64Image);
	// 	$decoded   = base64_decode($imageData);

	// 	if ($decoded === false) {
	// 		throw new \Exception('Base64 decode failed');
	// 	}

	// 	$image = Image::make($decoded)->resize(1200, 1600, function ($constraint) {
	// 		$constraint->aspectRatio();
	// 		$constraint->upsize();
	// 	});

	// 	// ✅ Force WebP conversion
	// 	$webpSupported = false;

	// 	if (function_exists('imagewebp')) {
	// 		$webpSupported = true; // GD with WebP
	// 	} elseif (class_exists(\Imagick::class)) {
	// 		$imagick = new \Imagick();
	// 		$webpSupported = in_array('WEBP', $imagick->queryFormats());
	// 	}

	// 	if ($webpSupported) {
	// 		$image->encode('webp', 85);
	// 		$filename = $folder . '/' . Str::uuid() . '.webp';
	// 	} else {
	// 		// fallback (if server doesn’t support WebP)
	// 		$image->encode('jpg', 85);
	// 		$filename = $folder . '/' . Str::uuid() . '.jpg';
	// 	}

	// 	Storage::disk('public')->put($filename, (string) $image);

	// 	return $filename;
	// }
	protected function resizeAndSaveBase64($base64Image, $folder)
	{
		$imageData = preg_replace(
			'/^data:image\/\w+;base64,/',
			'',
			$base64Image
		);

		$decoded = base64_decode($imageData);

		$image = Image::make($decoded)
			->resize(1200, 1600, function ($constraint) {
				$constraint->aspectRatio();
				$constraint->upsize();
			})
			->encode('webp', 85);

		$filename = uniqid() . '.webp';

		$destination = public_path("storage/{$folder}");

		if (!file_exists($destination)) {
			mkdir($destination, 0755, true);
		}

		file_put_contents(
			$destination . '/' . $filename,
			(string) $image
		);

		return "{$folder}/{$filename}";
	}

    /**
     * Display the specified resource.
     */
    
	public function show(string $id){
		$product = Product::with([
			'tags', 
			'headCategories', 
			'parentCategories', 
			'childCategories', 
			'variants.color', 
			'variants.size', 
			'variants.images',
			'relatedProducts'
		])->find($id);

		if (!$product) {
			return response()->json([
				'status' => 404,
				'success' => false,
				'message' => 'Product not found.'
			], 404);
		}

		// 🔑 Ensure all variants of a color have images
		foreach ($product->variants as $variant) {
			if ($variant->images->isEmpty()) {
				$baseVariant = $product->variants
					->where('color_id', $variant->color_id)
					->first();

				if ($baseVariant && $baseVariant->images->isNotEmpty()) {
					$variant->setRelation('images', $baseVariant->images);
				}
			}
			
			$defaultImage = $variant->images
				->where('is_default', 1)
				->first();

			if (!$defaultImage) {
				$defaultImage = $variant->images->first(); // fallback to first image
			}
			
			
			$variant->variant_default_image = $defaultImage 
				? asset('storage/' . $defaultImage->image) 
				: null;
		}
		
		// Supporting dropdown data
		$categories = ProductCategory::select('name','id','slug')->get()->toArray();
		$sub_categories = ProductSubCategory::select('id', 'name','slug','product_category_id')->get()->toArray();
		$product_colors = ProductColor::select('name','id','hexa_code','hexa_code_2')->where('status', true)->get()->toArray();
		$child_categories = ChildCategory::select('id', 'name', 'product_category_id','product_subcategory_id','slug')->get()->toArray();
		$product_tags = ProductTag::where('status', true)->pluck('name','id')->toArray();
		$product_new_tags = ProductTag::select('name','id')->where('status', true)->get()->toArray();
		$product_sizes = ProductSize::select('name','id')->where('status', true)->get()->toArray();
		$seasons = Season::where('is_active', true)->pluck('name', 'id')->toArray();
		$fabric_types = FabricType::where('status', true)->pluck('name','id')->toArray();
		$discounts = Discount::select('amount','id')->where('active', true)->get()->toArray();
		$brands = Brand::where('is_active', true)->pluck('brand_name','id')->toArray();

		$related_products = $product->relatedProducts->map(function($p){
			return [
				'id' => $p->id,
				'name' => $p->name,
				'amount' => $p->amount,
				'default_image' => $p->default_image ? asset('storage/' . $p->default_image) : null
			];
		});

		return response()->json([
			'status' => 200,
			'success' => true,
			'data' => new ProductDetailCollection(collect([$product])),
			'categories' => $categories,
			'sub_categories' => $sub_categories,
			'child_categories' => $child_categories,
			'product_tags' => $product_tags,
			'product_colors' => $product_colors,
			'product_sizes' => $product_sizes,
			'seasons' => $seasons,
			'fabric_types' => $fabric_types,
			'discounts' => $discounts,
			'brands' => $brands,
			'related_products' => $related_products,
		]);
	}

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id){
		$product = Product::with([
			'tags', 
			'headCategories', 
			'parentCategories', 
			'childCategories', 
			'variants.color', 
			'variants.size', 
			'variants.images',
			'relatedProducts'
		])->find($id);

		if (!$product) {
			return response()->json([
				'status' => 404,
				'success' => false,
				'message' => 'Product not found.'
			], 404);
		}

		// 🔑 Ensure all variants of a color have images (like in show)
		foreach ($product->variants as $variant) {
			if ($variant->images->isEmpty()) {
				$baseVariant = $product->variants
					->where('color_id', $variant->color_id)
					->first();

				if ($baseVariant && $baseVariant->images->isNotEmpty()) {
					$variant->setRelation('images', $baseVariant->images);
				}
			}
		}

		// Supporting dropdown data for edit form
		$categories        = ProductCategory::pluck('name','id')->toArray();
		$new_categories    = ProductCategory::select('name','id')->get()->toArray();
		$sub_categories    = ProductSubCategory::select('id','name','product_category_id')->get()->toArray();
		$child_categories  = ChildCategory::select('id','name','product_category_id','product_subcategory_id')->get()->toArray();
		$product_tags      = ProductTag::where('status', true)->pluck('name','id')->toArray();
		$product_new_tags  = ProductTag::select('name','id')->where('status', true)->get()->toArray();
		$product_colors    = ProductColor::select('name','id','hexa_code','hexa_code_2')
								->where('status', true)->get()->toArray();
		$product_sizes     = ProductSize::select('name','id')->where('status', true)->get()->toArray();
		$seasons           = Season::where('is_active', true)->pluck('name','id')->toArray();
		$fabric_types      = FabricType::where('status', true)->pluck('name','id')->toArray();
		$discounts         = Discount::select('amount','id')->where('active', true)->get()->toArray();
		$brands            = Brand::where('is_active', true)->pluck('brand_name','id')->toArray();
		$related_products  = Product::select('name','id')->get()->toArray();

		return response()->json([
			'status'           => 200,
			'success'          => true,
			'data'             => new ProductDetailCollection(collect([$product])),
			'categories'       => $categories,
			'new_categories'   => $new_categories,
			'sub_categories'   => $sub_categories,
			'child_categories' => $child_categories,
			'product_tags'     => $product_tags,
			'product_new_tags' => $product_new_tags,
			'product_colors'   => $product_colors,
			'product_sizes'    => $product_sizes,
			'seasons'          => $seasons,
			'fabric_types'     => $fabric_types,
			'discounts'        => $discounts,
			'brands'           => $brands,
			'related_products' => $related_products,
		]);
	}


    /**
     * Update the specified resource in storage.
     */
	public function update(Request $request, $id){
        set_time_limit(120);

        $messages = [
            'name.required'        => 'Product name is required.',
            'slug.unique'          => 'The slug must be unique.',
            'price.numeric'        => 'Price must be a valid number.',
            'default_image.image'  => 'Default image must be a valid image file.',
        ];

        $rules = [
            'name'                  => 'required|string|max:255',
            'slug'                  => 'nullable|string|max:255|unique:products,slug,' . $id,
            'short_description'     => 'nullable|string|max:500',
            'description'           => 'nullable|string',
            'price'                 => 'nullable|numeric',
            'stock'                 => 'nullable|integer',
            'weight'                => 'nullable|numeric',
            'length'                => 'nullable|numeric',
            'width'                 => 'nullable|numeric',
            'height'                => 'nullable|numeric',
            'status'                => 'nullable|boolean',
            'new'                   => 'nullable|boolean',
            'featured'              => 'nullable|boolean',
            'top_selling'           => 'nullable|boolean',
            'sale'                  => 'nullable|boolean',
            'video_url'             => 'nullable|url',
            'meta_title'            => 'nullable|string|max:255',
            'meta_description'      => 'nullable|string|max:500',
            'meta_keywords'         => 'nullable|string|max:500',
            'sku'                   => 'nullable|string|max:255',
            'hsn'                   => 'nullable|string|max:255',
            'cost_price'            => 'nullable|numeric',
            'selling_price'         => 'nullable|numeric',
            'discount'              => 'nullable|numeric',
            'gst'                   => 'nullable|numeric',
            'season_id'             => 'nullable|exists:seasons,id',
            'fabric_id'             => 'nullable|exists:fabric_types,id',
            'brand_id'              => 'nullable|exists:brands,id',
            'default_image'         => 'nullable',
            'gst_type'              => 'nullable|in:include,exclude',
            'images'                => 'nullable|array',
            'images.*'              => 'nullable',
            'tags'                  => 'nullable|array',
            'tags.*'                => 'exists:product_tags,id',
            'head_categories'       => 'nullable|array',
            'head_categories.*'     => 'exists:product_categories,id',
            'parent_categories'     => 'nullable|array',
            'parent_categories.*'   => 'exists:product_sub_categories,id',
            'child_categories'      => 'nullable|array',
            'child_categories.*'    => 'exists:child_categories,id',
            'related_product'       => 'nullable|array',
            'related_product.*'     => 'exists:products,id',
            'variants'              => 'nullable|array',
        ];

        $validator = Validator::make($request->all(), $rules, $messages);

        if ($validator->fails()) {
            return response()->json([
                'message' => implode(' ', $validator->errors()->all()),
                'status'  => 422,
                'success' => false,
            ]);
        }

        $product = Product::find($id);

        if (!$product) {
            return response()->json([
                'message' => 'Product not found.',
                'status'  => 404,
                'success' => false,
            ]);
        }

        // ── DEFAULT IMAGE ────────────────────────────────────────────────────
        if ($request->hasFile('default_image')) {
            $product->default_image = $this->resizeAndSaveImage(
                $request->file('default_image'), 'products'
            );
        } elseif ($request->filled('default_image') && Str::startsWith($request->default_image, 'data:image')) {
            $product->default_image = $this->resizeAndSaveBase64(
                $request->default_image, 'products'
            );
        }

        // ── PRODUCT FIELDS ───────────────────────────────────────────────────
        $product->fill([
            'name'             => $request->name,
            'slug'             => $request->slug ?? Str::slug($request->name),
            'short_description'=> $request->short_description,
            'description'      => $request->description,
            'price'            => $request->price,
            'stock'            => $request->stock,
            'weight'           => $request->weight   ?? 0,
            'length'           => $request->length   ?? 0,
            'width'            => $request->width    ?? 0,
            'height'           => $request->height   ?? 0,
            'status'           => $request->status   ?? 0,
            'new'              => $request->new      ?? 0,
            'featured'         => $request->featured ?? 0,
            'top_selling'      => $request->top_selling ?? 0,
            'sale'             => $request->sale     ?? 0,
            'video_url'        => $request->video_url,
            'meta_title'       => $request->meta_title,
            'meta_description' => $request->meta_description,
            'meta_keywords'    => $request->meta_keywords,
            'sku'              => $request->sku,
            'hsn'              => $request->hsn,
            'cost_price'       => $request->cost_price,
            'selling_price'    => $request->selling_price,
            'discount_id'      => $request->discount,
            'gst'              => $request->gst,
            'gst_type'         => $request->gst_type,
            'season_id'        => $request->season_id,
            'fabric_id'        => $request->fabric_id,
            'brand_id'         => $request->brand_id,
            'color_ids'        => $request->color_ids ? json_encode($request->color_ids) : null,
            'size_ids'         => $request->size_ids  ? json_encode($request->size_ids)  : null,
        ]);

        $product->save();

        // ── SYNC RELATIONS ───────────────────────────────────────────────────
        $product->tags()->sync($request->tags ?? []);
        $product->headCategories()->sync($request->head_categories ?? []);
        $product->parentCategories()->sync($request->parent_categories ?? []);
        $product->childCategories()->sync($request->child_categories ?? []);
        $product->relatedProducts()->sync($request->related_product ?? []);

        // ── PRODUCT GALLERY IMAGES ───────────────────────────────────────────
        if ($request->has('images') && is_array($request->images)) {
            $newGalleryPaths = [];

            foreach ($request->images as $image) {
                if ($image instanceof \Illuminate\Http\UploadedFile) {
                    $newGalleryPaths[] = $this->resizeAndSaveImage($image, 'products');
                } elseif (is_string($image) && Str::startsWith($image, 'data:image')) {
                    $newGalleryPaths[] = $this->resizeAndSaveBase64($image, 'products');
                }
            }

            if (!empty($newGalleryPaths)) {
                $oldImages = $product->images()->get();
                foreach ($oldImages as $oldImage) {
                    $oldPath = storage_path('app/public/' . $oldImage->image_path);
                    if (file_exists($oldPath)) {
                        @unlink($oldPath);
                    }
                    $oldImage->delete();
                }

                foreach ($newGalleryPaths as $key => $path) {
                    $product->images()->create([
                        'image_path' => $path,
                        'alt_text'   => pathinfo($path, PATHINFO_FILENAME),
                        'is_primary' => $key === 0 ? 1 : 0,
                    ]);
                }
            }
        }

        // ── VARIANTS ─────────────────────────────────────────────────────────
        if ($request->has('variants') && !empty($request->variants)) {
            DB::transaction(function () use ($request, $product) {

                $receivedVariantIds  = [];
                $variantsByColor = collect($request->variants)->groupBy('color_id');

                foreach ($variantsByColor as $colorId => $variantsInColor) {

                    $firstVariant   = $variantsInColor->first();
                    $incomingImages = $firstVariant['images'] ?? [];

                    // ── IMAGE CLASSIFICATION ─────────────────────────────────
                    // We split incoming images into two buckets:
                    //   $keepPaths  → existing images the user kept (relative DB paths)
                    //   $newPaths   → brand-new files/base64 just uploaded now
                    //
                    // Key rule: NEVER download a URL. Extract the relative path from it.
                    // Key rule: If a path is already "product_variants/xxx.webp" use as-is.

                    $keepPaths = collect(); // relative paths to KEEP in DB
                    $newPaths  = collect(); // freshly processed paths to INSERT

                    foreach ($incomingImages as $img) {

                        // ── New UploadedFile ──────────────────────────────────
                        if ($img instanceof \Illuminate\Http\UploadedFile) {
                            $saved = $this->resizeAndSaveImage($img, 'product_variants');
                            if ($saved) {
                                $newPaths->push($saved);
                            }
                            continue;
                        }

                        if (!is_string($img) || trim($img) === '') {
                            continue;
                        }

                        // ── New base64 image ──────────────────────────────────
                        if (Str::startsWith($img, 'data:image')) {
                            $saved = $this->resizeAndSaveBase64($img, 'product_variants');
                            if ($saved) {
                                $newPaths->push($saved);
                            }
                            continue;
                        }

                        // ── Already-saved relative path ───────────────────────
                        // e.g.  "product_variants/66abc123.webp"
                        if (str_starts_with($img, 'product_variants/')) {
                            $keepPaths->push($img);
                            continue;
                        }

                        // ── Full URL from asset() ─────────────────────────────
                        // e.g.  "https://domain.com/storage/product_variants/66abc123.webp"
                        // We ONLY extract the relative part — never file_get_contents.
                        if (filter_var($img, FILTER_VALIDATE_URL)) {
                            $urlPath  = parse_url($img, PHP_URL_PATH);
                            // Remove leading "/storage/" to get "product_variants/xxx.webp"
                            $relative = ltrim(
                                preg_replace('#^/storage/#', '', $urlPath),
                                '/'
                            );
                            if (!empty($relative) && str_starts_with($relative, 'product_variants/')) {
                                $keepPaths->push($relative);
                            }
                            continue;
                        }
                    }

                    // ── PROCESS EACH SIZE VARIANT FOR THIS COLOR ─────────────
                    foreach ($variantsInColor as $variant) {

                        // Upsert the variant row
                        $variantModel = $product->variants()->updateOrCreate(
                            [
                                'color_id' => $colorId,
                                'size_id'  => $variant['size_id'],
                            ],
                            [
                                'stock' => $variant['stock'] ?? 0,
                                'sku'   => $variant['sku']   ?? null,
                            ]
                        );

                        $receivedVariantIds[] = $variantModel->id;

                        // Fresh DB query — bypass any Eloquent relation cache
                        $dbImages = DB::table('product_variant_images')
                            ->where('product_variant_id', $variantModel->id)
                            ->get();

                        // ── DELETE only removed images ────────────────────────
                        // "removed" = in DB but NOT in $keepPaths
                        foreach ($dbImages as $dbImg) {
                            if (!$keepPaths->contains($dbImg->image)) {
                                // User removed this image → delete disk + DB
                                $fullPath = storage_path('app/public/' . $dbImg->image);
                                if (file_exists($fullPath)) {
                                    @unlink($fullPath);
                                }
                                DB::table('product_variant_images')
                                    ->where('id', $dbImg->id)
                                    ->delete();
                            }
                        }

                        // ── INSERT only new images ────────────────────────────
                        if ($newPaths->isNotEmpty()) {

                            // Check if a primary image already exists after deletions
                            $primaryExists = DB::table('product_variant_images')
                                ->where('product_variant_id', $variantModel->id)
                                ->where('is_default', 1)
                                ->exists();

                            $insertRows = [];
                            foreach ($newPaths as $i => $path) {
                                $insertRows[] = [
                                    'product_variant_id' => $variantModel->id,
                                    'image'              => $path,
                                    'is_default'         => (!$primaryExists && $i === 0) ? 1 : 0,
                                    'color_id'           => $colorId,
                                    'size_id'            => $variant['size_id'],
                                    'created_at'         => now(),
                                    'updated_at'         => now(),
                                ];
                            }

                            DB::table('product_variant_images')->insert($insertRows);
                        }
                    }
                }

                // ── DELETE VARIANTS not present in this request ───────────────
                $product->variants()
                    ->whereNotIn('id', $receivedVariantIds)
                    ->get()
                    ->each(function ($variant) {
                        // Eager-load images via direct query to avoid stale relations
                        $images = DB::table('product_variant_images')
                            ->where('product_variant_id', $variant->id)
                            ->get();

                        foreach ($images as $img) {
                            $p = storage_path('app/public/' . $img->image);
                            if (file_exists($p)) {
                                @unlink($p);
                            }
                        }

                        DB::table('product_variant_images')
                            ->where('product_variant_id', $variant->id)
                            ->delete();

                        $variant->delete();
                    });
            });
        }

        // ── SET DEFAULT VARIANT ───────────────────────────────────────────────
        if ($request->default_color && $request->default_size) {
            $defaultVariant = ProductVariant::where('product_id', $product->id)
                ->where('color_id', $request->default_color)
                ->where('size_id',  $request->default_size)
                ->first();

            if ($defaultVariant) {
                ProductVariant::where('product_id', $product->id)
                    ->where('status', 1)
                    ->update(['status' => 0]);

                $defaultVariant->status = 1;
                $defaultVariant->save();
            }
        }

        // ── RESPONSE ─────────────────────────────────────────────────────────
        return response()->json([
            'message' => 'Product updated successfully.',
            'status'  => 200,
            'success' => true,
            'data'    => $product->load([
                'tags',
                'headCategories',
                'parentCategories',
                'childCategories',
                'relatedProducts',
                'variants.images',
            ]),
        ]);
    }


    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id){
		$product = Product::with(['variants'])->find($id);

		if (!$product) {
			return response()->json([
				'message' => 'Product not found.',
				'status' => 404,
				'success' => false,
			]);
		}

		// Delete default image
		if ($product->default_image && Storage::disk('public')->exists($product->default_image)) {
			Storage::disk('public')->delete($product->default_image);
		}

		// Delete multiple images
		if (!empty($product->images)) {
			$images = json_decode($product->images, true);
			if (is_array($images)) {
				foreach ($images as $img) {
					$path = is_array($img) ? ($img['path'] ?? null) : $img;
					if ($path && Storage::disk('public')->exists($path)) {
						Storage::disk('public')->delete($path);
					}
				}
			}
		}

		// Delete variant images
		foreach ($product->variants as $variant) {
			if (!empty($variant->images)) {
				$vImages = json_decode($variant->images, true);
				if (is_array($vImages)) {
					foreach ($vImages as $vImg) {
						$vPath = is_array($vImg) ? ($vImg['path'] ?? null) : $vImg;
						if ($vPath && Storage::disk('public')->exists($vPath)) {
							Storage::disk('public')->delete($vPath);
						}
					}
				}
			}
		}

		// Delete variants
		$product->variants()->delete();

		// Detach pivot relations
		$product->tags()->detach();
		$product->headCategories()->detach();
		$product->parentCategories()->detach();
		$product->childCategories()->detach();
		$product->relatedProducts()->detach();

		// Delete product
		$product->delete();

		return response()->json([
			'message' => 'Product deleted successfully.',
			'status' => 200,
			'success' => true,
		]);
	}


	public function generate_variant(Request $request){
		// Custom validation messages
		$messages = [
			'colors.required'   => 'Please select at least one color.',
			'colors.array'      => 'Colors must be sent as an array.',
			'colors.*.exists'   => 'Selected color does not exist.',
			'sizes.required'    => 'Please select at least one size.',
			'sizes.array'       => 'Sizes must be sent as an array.',
			'sizes.*.exists'    => 'Selected size does not exist.',
		];

		// Validation rules
		$rules = [
			'colors'   => 'required|array|min:1',
			'colors.*' => 'required|integer|exists:product_colors,id',
			'sizes'    => 'required|array|min:1',
			'sizes.*'  => 'required|integer|exists:product_sizes,id',
		];

		// Run validator
		$validator = Validator::make($request->all(), $rules, $messages);

		if ($validator->fails()) {
			return response()->json([
				'message' => implode(' ', $validator->errors()->all()),
				'status'  => 422,
				'success' => false,
			]);
		}

		// Fetch valid colors and sizes
		$colors = ProductColor::whereIn('id', $request->colors)->get(['id', 'name']);
		$sizes  = ProductSize::whereIn('id', $request->sizes)->get(['id', 'name']);

		$variants = [];

		foreach ($colors as $color) {
			foreach ($sizes as $size) {
				$variants[] = [
					'color_id' => $color->id,
					'color'    => $color->name,
					'size_id'  => $size->id,
					'size'     => $size->name,
					'stock'    => 0,      // Default stock
					'sku'      => null,   // Placeholder SKU
					'images'   => [],     // Empty image list
				];
			}
		}

		return response()->json([
			'message' => 'Variants generated successfully.',
			'status'  => 200,
			'success' => true,
			'data'    => $variants,
		]);
	}
	
	public function update_stock(Request $request, $id){
		$validator = Validator::make($request->all(), [
			'stock' => 'required|integer|min:0',
		], [
			'stock.required' => 'Stock is required.',
			'stock.integer'  => 'Stock must be an integer.',
			'stock.min'      => 'Stock cannot be negative.',
		]);

		if ($validator->fails()) {
			return response()->json([
				'success' => false,
				'status'  => 422,
				'errors'  => $validator->errors(),
			], 422);
		}

		$product = Product::findOrFail($id);
		$defaultVariant = $product->defaultVariant;

		if ($defaultVariant) {
			$defaultVariant->stock = $request->stock;
			$defaultVariant->save();
		} else {
			// fallback: update product stock directly
			$product->stock = $request->stock;
			$product->save();
		}

		return response()->json([
			'success' => true,
			'status'  => 200,
			'message' => 'Stock updated successfully.',
			'data'    => [
				'id'    => $product->id,
				'name'  => $product->name,
				'stock' => $defaultVariant?->stock ?? $product->stock,
			]
		]);
	}


	public function product_categories(Request $request, $slug){
		$category = ProductCategory::with([
			'products' => function ($q) {
				$q->where('products.status', 1)
				  ->select('products.id', 'products.name', 'products.slug', 'products.price', 'products.cost_price', 'products.selling_price', 'products.default_image')
				  ->with([
					  'variants' => function ($v) {
						  $v->select('id', 'product_id', 'color_id', 'size_id', 'stock')
							->with([
								'color:id,name,hexa_code,hexa_code_2',
								'size:id,name'
							]);
					  }
				  ]);
			}
		])
		->select('id', 'name', 'slug')
		->where('slug', $slug)
		->first();

		if (!$category) {
			return response()->json([
				'status'  => false,
				'message' => 'Category not found',
				'data'    => null
			], 404);
		}

		// Transform default_image to full URL
		$category->products->transform(function ($product) {
			$product->default_image = $product->default_image
				? asset('storage/' . $product->default_image)
				: null;
			return $product;
		});
		$wishlistCount = 0;
		$cartCount = 0;

		if (auth('api')->id()) {
			$wishlistCount = ProductWishlist::where('user_id', auth('api')->id())->count();
			$cartCount     = Cart::where('user_id', auth('api')->id())->count();
		}

		return response()->json([
			'status'  => true,
			'message' => 'Category with products fetched successfully',
			'data'    => $category,
			 'wishlist'  => $wishlistCount,
			'cart'      => $cartCount,
		]);
	}




	public function product_sub_categories(Request $request, $slug){
		$subCategory = ProductSubCategory::with([
			'products' => function ($q) {
				$q->where('products.status', 1)
				  ->select('products.id', 'products.name', 'products.slug', 'products.price', 'products.cost_price', 'products.selling_price', 'products.default_image')
				  ->with([
					  'variants' => function ($v) {
						  $v->select('id', 'product_id', 'color_id', 'size_id', 'stock')
							->with([
								'color:id,name,hexa_code,hexa_code_2',
								'size:id,name'
							]);
					  }
				  ]);
			}
		])
		->select('id', 'name', 'slug', 'product_category_id')
		->where('slug', $slug)
		->firstOrFail();

		// Transform default_image to full URL
		$subCategory->products->transform(function ($product) {
			$product->default_image = $product->default_image
				? asset('storage/' . $product->default_image)
				: null;
			return $product;
		});

		return response()->json([
			'status'  => true,
			'message' => 'SubCategory with products fetched successfully',
			'data'    => $subCategory
		]);
	}


	public function product_child_categories(Request $request, $slug){
     	$childCategory = ChildCategory::with([
			'products' => function ($q) {
				$q->where('products.status', 1)
				->select('products.id', 'products.name', 'products.slug', 'products.price', 'products.cost_price', 'products.selling_price', 'products.default_image', 'products.discount_id') // 👈 include discount_id
				->with([
					'discount:id,amount,name', // 👈 eager load discount
					'variants' => function ($v) {
						$v->select('id', 'product_id', 'color_id', 'size_id', 'stock')
							->with([
								'color:id,name,hexa_code,hexa_code_2',
								'size:id,name',
								'images:id,product_variant_id,image,is_default'
							]);
					}
				]);
			}
		])
		->select('id', 'name', 'slug', 'product_category_id', 'product_subcategory_id')
		->where('slug', $slug)
		->firstOrFail();

		// Transform images into full URLs
		$childCategory->products->transform(function ($product) {
			// product default image
			$product->default_image = $product->default_image
				? asset('storage/' . $product->default_image)
				: null;

			// variant default image
			foreach ($product->variants as $variant) {
				$defaultImage = $variant->images->where('is_default', 1)->first();

				if (!$defaultImage) {
					$defaultImage = $variant->images->first(); // fallback
				}

				$variant->variant_default_image = $defaultImage
					? asset('storage/' . $defaultImage->image)
					: null;
			}

			return $product;
		});

		return response()->json([
			'status'  => true,
			'message' => 'ChildCategory with products fetched successfully',
			'data'    => $childCategory
		]);
	}


	public function bulk_product_delete(Request $request){
		$validator = Validator::make($request->all(), [
			'ids'   => 'required|array|min:1',
			'ids.*' => 'integer|exists:products,id', // change "products" to your table name
		], [
			'ids.required' => 'Please select at least one item to delete.',
			'ids.array'    => 'Invalid request format.',
			'ids.*.exists' => 'One or more items do not exist.',
		]);

		if ($validator->fails()) {
			return response()->json([
				'success' => false,
				'status'  => 422,
				'errors'  => $validator->errors(),
			], 422);
		}

		// Perform deletion
		$count = Product::whereIn('id', $request->ids)->delete();

		return response()->json([
			'success' => true,
			'status'  => 200,
			'message' => "{$count} product(s) deleted successfully.",
			'deleted_ids' => $request->ids,
		]);
	}


	
}
