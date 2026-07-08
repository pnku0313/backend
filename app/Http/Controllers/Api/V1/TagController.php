<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Carbon\Carbon;
use App\Models\ProductTag;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use App\Http\Resources\TagListCollection;
use App\Http\Resources\TagDetailCollection;

class TagController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request){
		$search   = $request->get('search');
		$sortBy   = $request->get('sortBy', 'created_at'); // default sort column
		$sortDir  = $request->get('sortDir', 'desc');      // default sort direction
		$perPage  = (int) $request->get('perPage', 10);    // default 10 per page

		$query = ProductTag::query()->where('status', '!=', 2); // Exclude deleted

		if (!empty($search)) {
			$query->where(function ($q) use ($search) {
				$q->where('name', 'like', "%{$search}%")
				  ->orWhere('status', 'like', "%{$search}%");
			});
		}

		$tags = $query->orderBy($sortBy, $sortDir)
					  ->paginate($perPage);

		return new TagListCollection($tags);
	}



    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request){
		$messages = [
			'name.regex' => 'Color name can contain only letters, spaces, and hyphens.',
		];

		$rules = [
			'name' => 'required|min:2|max:191|regex:/^[A-Za-z\s\-]+$/',
			'status' => 'nullable|boolean',
		];

		$validator = Validator::make($request->all(), $rules, $messages);

		if ($validator->fails()) {
			return response()->json([
				'message' => implode(' ', $validator->errors()->all()),
				'status' => 422,
				'success' => false,
			]);
		}

		$color = new ProductTag(); // Assuming model is App\Models\ProductColor
		$color->name = $request->name;
		$color->status = $request->status ?? 1; // Default to 1 if not provided
		$color->save();

		return response()->json([
			'message' => 'Product tag saved successfully.',
			'status' => 201,
			'success' => true,
			'data' => $color,
		]);
	}

    /**
     * Display the specified resource.
     */
     public function show(string $id)
    {
       return new TagListCollection(ProductTag::where('id', $id)->get());
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        return new TagListCollection(ProductTag::where('id', $id)->get());
    }

    /**
     * Update the specified resource in storage.
     */
     public function update(Request $request, $id)
    {
        $messages = [
            'name.regex' => 'Tag name can contain only letters, spaces, and hyphens.',
        ];

        $rules = [
            'name'   => 'required|min:2|max:191|regex:/^[A-Za-z\s\-]+$/',
            'status' => 'nullable|boolean',
        ];

        $validator = Validator::make($request->all(), $rules, $messages);

        if ($validator->fails()) {
            return response()->json([
                'message' => implode(' ', $validator->errors()->all()),
                'status'  => 422,
                'success' => false,
            ], 422);
        }

        $tag = ProductTag::find($id);

        if (!$tag) {
            return response()->json([
                'message' => 'Product tag not found.',
                'status'  => 404,
                'success' => false,
            ], 404);
        }

        $tag->update([
            'name'   => $request->name,
            'status' => $request->status ?? 1,
        ]);

        return response()->json([
            'message' => 'Product tag updated successfully.',
            'status'  => 200,
            'success' => true,
            'data'    => $tag,
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        $tag = ProductTag::find($id);

        if (!$tag) {
            return response()->json([
                'status'  => 404,
                'success' => false,
                'message' => 'Product tag not found.',
            ], 404);
        }

        $tag->delete();

        return response()->json([
            'status'  => 200,
            'success' => true,
            'message' => 'Product tag deleted successfully.',
        ]);
    }
	public function bulk_product_tag_delete(Request $request){
		$validator = Validator::make($request->all(), [
			'ids'   => 'required|array|min:1',
			'ids.*' => 'integer|exists:product_tags,id', // table: product_tags
		], [
			'ids.required' => 'Please select at least one product tag to delete.',
			'ids.array'    => 'Invalid request format.',
			'ids.*.exists' => 'One or more product tags do not exist.',
		]);

		if ($validator->fails()) {
			return response()->json([
				'success' => false,
				'status'  => 422,
				'errors'  => $validator->errors(),
			], 422);
		}

		// Perform deletion
		$count = ProductTag::whereIn('id', $request->ids)->delete();

		return response()->json([
			'success'     => true,
			'status'      => 200,
			'message'     => "{$count} product tag(s) deleted successfully.",
			'deleted_ids' => $request->ids,
		]);
	}

}
