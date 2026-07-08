<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Carbon\Carbon;
use App\Models\FAQ;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use App\Http\Resources\FAQCollection;
use App\Http\Resources\FAQDetailCollection;
class FAQController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request){
		$search   = $request->get('search');
		$sortBy   = $request->get('sortBy', 'created_at'); // default sort column
		$sortDir  = $request->get('sortDir', 'desc');      // default sort direction
		$perPage  = (int) $request->get('perPage', 10);    // default 20 per page

		$query = FAQ::query();

		if (!empty($search)) {
			$query->where(function ($q) use ($search) {
				$q->where('question', 'like', "%{$search}%")
				  ->orWhere('answer', 'like', "%{$search}%");
			});
		}

		$faqs = $query->orderBy($sortBy, $sortDir)
					  ->paginate($perPage);

		return new FAQCollection($faqs);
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
			'question.required' => 'The question field is required.',
			'answer.required' => 'The answer field is required.',
			'question.regex' => 'The question can contain only letters, numbers, spaces, and basic punctuation.',
		];

		$rules = [
			'question' => 'required|string|min:3|regex:/^[A-Za-z0-9\s\?\!\,\.\-]+$/',
			'answer' => 'required|string|min:3',
			'category' => 'nullable|string|max:255',
			'is_active' => 'nullable|boolean',
		];

		$validator = Validator::make($request->all(), $rules, $messages);

		if ($validator->fails()) {
			return response()->json([
				'message' => implode(' ', $validator->errors()->all()),
				'status' => 422,
				'success' => false,
			]);
		}

		$faq = new Faq();
		$faq->question = $request->question;
		$faq->answer = $request->answer;
		$faq->category = $request->category;
		$faq->is_active = $request->is_active ?? 0;
		$faq->save();

		return response()->json([
			'message' => 'FAQ created successfully.',
			'status' => 201,
			'success' => true,
			'data' => $faq,
		]);
	}

    /**
     * Display the specified resource.
     */
     public function show(string $id){
      return new FAQDetailCollection(FAQ::where('id', $id)->get());
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
      return new FAQDetailCollection(FAQ::where('id', $id)->get());
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id){
		$messages = [
			'question.required' => 'The question field is required.',
			'answer.required' => 'The answer field is required.',
			'question.regex' => 'The question can contain only letters, numbers, spaces, and basic punctuation.',
		];

		$rules = [
			'question' => 'required|string|min:3|regex:/^[A-Za-z0-9\s\?\!\,\.\-]+$/',
			'answer' => 'required|string|min:3',
			'category' => 'nullable|string|max:255',
			'is_active' => 'nullable|boolean',
		];

		$validator = Validator::make($request->all(), $rules, $messages);

		if ($validator->fails()) {
			return response()->json([
				'message' => implode(' ', $validator->errors()->all()),
				'status' => 422,
				'success' => false,
			]);
		}

		$faq = Faq::find($id);

		if (!$faq) {
			return response()->json([
				'message' => 'FAQ not found.',
				'status' => 404,
				'success' => false,
			]);
		}

		$faq->question = $request->question;
		$faq->answer = $request->answer;
		$faq->category = $request->category;
		$faq->is_active = $request->is_active ?? $faq->is_active;
		$faq->save();

		return response()->json([
			'message' => 'FAQ updated successfully.',
			'status' => 200,
			'success' => true,
			'data' => $faq,
		]);
	}

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id){
		$faq = FAQ::find($id);
		if (!$faq) {
			return response()->json([
				'status' => 404,
				'success' => false,
				'message' => 'Faq not found.',
			]);
		}
		$faq->save();
		$faq->delete();   // then delete
		return response()->json([
			'status' => 200,
			'success' => true,
			'message' => 'faq deleted successfully.',
		]);
	}
	public function bulk_faq_delete(Request $request){
		$validator = Validator::make($request->all(), [
			'ids'   => 'required|array|min:1',
			'ids.*' => 'integer|exists:faqs,id', // table: faqs
		], [
			'ids.required' => 'Please select at least one FAQ to delete.',
			'ids.array'    => 'Invalid request format.',
			'ids.*.exists' => 'One or more FAQs do not exist.',
		]);

		if ($validator->fails()) {
			return response()->json([
				'success' => false,
				'status'  => 422,
				'errors'  => $validator->errors(),
			], 422);
		}

		// Perform deletion
		$count = Faq::whereIn('id', $request->ids)->delete();

		return response()->json([
			'success'     => true,
			'status'      => 200,
			'message'     => "{$count} FAQ(s) deleted successfully.",
			'deleted_ids' => $request->ids,
		]);
	}

}
