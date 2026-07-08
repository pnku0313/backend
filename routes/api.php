<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use App\Http\Controllers\Site\V1\FrontProductController;
use App\Http\Controllers\Site\V1\WishlistController;
use App\Http\Controllers\Site\V1\PayuWebhookController;
use App\Http\Controllers\Site\V1\UserDashboardController;
use App\Http\Controllers\Site\V1\SiteMenuController;
use App\Http\Controllers\Site\V1\PlacedOrderController;
use App\Http\Controllers\Site\V1\SiteBannerController;
use App\Http\Controllers\Site\V1\SiteBlogController;
use App\Http\Controllers\Site\V1\BlogCommentController;
use App\Http\Controllers\Site\V1\ForgotPasswordController;
use App\Http\Controllers\Site\V1\BlueDartController;
use App\Http\Controllers\Site\SiteHomeSliderController;
use App\Http\Controllers\Api\V1\{
	ReportController,
    UserController,
    UserProfileController,
    RoleController,
    PermissionController,
    BannerController,
    HomeSliderController,
    PageController,
    BlogCategoryController,
    BlogController,
    CartController,
    CustomerController,
    DashboardController,
    DiscountController,
    FAQController,
    NotificationController,
    OrderController,
    ProductBrandController,
    ProductCategoryController,
    ProductColorController,
    ProductReviewController,
    ProductSizeController,
    ProductSubCategoryController,
    SubscriberController,
    TagController,
    UserAddressController,
	CouponController,
	SeasonController,
	FabricTypeController,
	ProductController,
	ProductChildCategoryController,
	ProductStockAlertController,
	CountryStateCityController,
	ProductImportController,
	SettingController,
	AdminBlogCommentController,
	ConsignmentController,
	ShipmentController,
};

/* Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum'); */
Route::get('/email/verify/{id}/{hash}', [UserController::class, 'verify'])
    ->middleware(['signed'])
    ->name('verification.verify');

Route::middleware(['auth:api'])->post('/email/verification-notification', function (Request $request) {
    if ($request->user()->hasVerifiedEmail()) {
        return response()->json(['message' => 'Already verified']);
    }
    $request->user()->sendEmailVerificationNotification();
    return response()->json(['message' => 'Verification email resent']);
})->name('verification.send');


// 🔓 Public Routes
Route::post('login', [UserController::class, 'login'])->name('login');
Route::post('register', [UserController::class, 'register']);

Route::post('password/email', [ForgotPasswordController::class, 'forgot']);
Route::post('reset-password', [ForgotPasswordController::class, 'changePassword']);
Route::post('change-password-phone', [ForgotPasswordController::class, 'changePasswordPhone']);
Route::get('/search', [SiteMenuController::class, 'search']);

Route::get('/bluedart/token-test', [BlueDartController::class, 'tokenTest']);
Route::get('/bluedart/track', [BlueDartController::class, 'track']);
Route::post('/bluedart/shipment', [BlueDartController::class, 'createShipment']);

Route::apiResource('site-slider', SiteHomeSliderController::class);
Route::apiResource('site-banner', SiteBannerController::class);
Route::apiResource('site-blogs', SiteBlogController::class);
Route::apiResource('site-post-comment', BlogCommentController::class);
Route::get('site-post-list',[SiteBlogController::class, 'blog_list']);
Route::get('products/new-arrivals', [FrontProductController::class, 'new_arrivals']);
Route::post('send-cod-order-confirmation',
    [OrderController::class, 'sendCodOrderConfirmation']
);

// 🔒 Protected Routes (Require Login)
Route::middleware(['auth:api'])->group(function () {

    // User profile
    Route::get('get-user-details', [UserController::class, 'getProfile']);
	Route::apiResource('get-user-orders', PlacedOrderController::class);
    Route::post('update-profile/me', [UserController::class, 'updateProfile']);
    Route::post('logout/me', [UserController::class, 'signout']);
	Route::apiResource('user-dashboard',UserDashboardController::class);
	Route::get('/cart-count', [CartController::class, 'cart_count']);
	Route::apiResource('settings',SettingController::class);
	Route::post('setting/bulk-delete', [SettingController::class, 'bulk_setting_delete']);
	Route::apiResource('notifications', NotificationController::class);
	Route::post('notification/bulk-delete', [NotificationController::class, 'bulk_notification_delete']);
	Route::get('mark-as-read/{id}', [NotificationController::class,'markAsRead']);
	Route::post('mark-as-all-read', [NotificationController::class,'bulkMarkAsRead']);
	Route::get('/notification-count', [NotificationController::class, 'count_notification']);
	Route::patch('users/{id}/status', [UserProfileController::class, 'updateStatus']);
	Route::patch('product-reviews/{id}/status', [ProductReviewController::class, 'updateStatus']);
	Route::apiResource('post-comment',AdminBlogCommentController::class);
	
	Route::post('blog-comment/{id}', [AdminBlogCommentController::class, 'updateStatus']);
	
	Route::post('post-comment/bulk-delete', [AdminBlogCommentController::class, 'bulk_post_comment_delete']);

});

Route::get('/orders-export', [OrderController::class, 'export']);

Route::get('/shipping-charge', [CartController::class, 'shipping_charge']);
    // Users
    Route::apiResource('users', UserProfileController::class);
	Route::post('user/bulk-delete', [UserProfileController::class, 'bulk_user_delete']);

    // Roles
    Route::apiResource('roles', RoleController::class);
	Route::post('role/bulk-delete', [RoleController::class, 'bulk_role_delete']);

    // Permission
    Route::apiResource('permissions', PermissionController::class);
	Route::post('permission/bulk-delete', [PermissionController::class, 'bulk_permission_delete']);

    // Banners
    Route::apiResource('banners', BannerController::class);
	Route::post('banner/bulk-delete', [BannerController::class, 'bulk_banner_delete']);

    // Home Slider
    Route::apiResource('sliders', HomeSliderController::class);
	Route::post('slider/bulk-delete', [HomeSliderController::class, 'bulk_home_slider_delete']);

    // Static Pages
    Route::apiResource('pages', PageController::class);
	Route::post('page/bulk-delete', [PageController::class, 'bulk_page_delete']);

    // Blog Categories
    Route::apiResource('blog-categories', BlogCategoryController::class);
	Route::post('blog-category/bulk-delete', [BlogCategoryController::class, 'bulk_category_delete']);

    // Blogs
    Route::apiResource('blogs', BlogController::class);
	Route::post('blog/bulk-delete', [BlogController::class, 'bulk_post_delete']);

    // Cart
    Route::apiResource('cart', CartController::class);
	Route::delete('cart', [CartController::class, 'clear'])->name('cart.clear');


    // Customers
    Route::apiResource('customers', CustomerController::class);
	Route::post('customer/bulk-delete', [CustomerController::class, 'bulk_customer_delete']);

    // Dashboard
    Route::apiResource('dashboard', DashboardController::class);

    // Discounts
    Route::apiResource('discounts', DiscountController::class);
	Route::post('discount/bulk-delete', [DiscountController::class, 'bulk_discount_delete']);

    // FAQ
    Route::apiResource('faqs', FAQController::class);
	Route::post('faq/bulk-delete', [FAQController::class, 'bulk_faq_delete']);

    // Notifications
    

    // Orders
    Route::apiResource('orders', OrderController::class);
	Route::post('order/bulk-delete', [OrderController::class, 'bulk_order_delete']);

	Route::get('countries', [CountryStateCityController::class, 'index']);
    Route::get('states/{country_id?}', [CountryStateCityController::class, 'states']);
    Route::get('cities/{state_id?}', [CountryStateCityController::class, 'cities']);
	Route::post('order/{id}', [OrderController::class, 'updateStatus']);
	Route::get('/paypal/success', [OrderController::class, 'paypalSuccess'])->name('paypal.success');
	Route::get('/paypal/cancel', [OrderController::class, 'paypalCancel'])->name('paypal.cancel');
	Route::post('/payments/payu/success', [OrderController::class, 'success'])
	->name('payu.success');
	Route::post('/payments/payu/failure', [OrderController::class, 'failure'])
	->name('payu.failure');
	
	Route::apiResource('reports', ReportController::class);


    // Product Brands
    Route::apiResource('product-brands', ProductBrandController::class);
	Route::post('product-brand/bulk-delete', [ProductBrandController::class, 'bulk_brand_delete']);

    // Coupons
    Route::apiResource('coupons', CouponController::class);
	Route::post('coupon/bulk-delete', [CouponController::class, 'bulk_product_coupon_delete']);

    // Product Categories
    Route::apiResource('product-categories', ProductCategoryController::class);
	Route::post('product-category/bulk-delete', [ProductCategoryController::class, 'bulk_product_category_delete']);
	
    Route::apiResource('product-sub-categories', ProductSubCategoryController::class);
	Route::post('product-sub-category/bulk-delete', [ProductSubCategoryController::class, 'bulk_product_subcategory_delete']);
	
    Route::apiResource('product-child-categories', ProductChildCategoryController::class);
	Route::post('product-child-category/bulk-delete', [ProductChildCategoryController::class, 'bulk_child_category_delete']);
	
	// Products by main Category slug
	Route::get('/category/{slug}/products', [ProductController::class, 'product_categories']);

	// Products by SubCategory slug
	Route::get('/subcategory/{slug}/products', [ProductController::class, 'product_sub_categories']);

	// Products by ChildCategory slug
	Route::get('/child-category/{slug}/products', [ProductController::class, 'product_child_categories']);


    // Product Colors
    Route::apiResource('product-colors', ProductColorController::class);
	Route::post('product-color/bulk-delete', [ProductColorController::class, 'bulk_product_color_delete']);
	

    // Product Reviews
    Route::apiResource('product-reviews', ProductReviewController::class);
	Route::post('product-review/bulk-delete', [ProductReviewController::class, 'bulk_product_review_delete']);

    // Product Sizes
    Route::apiResource('product-sizes', ProductSizeController::class);
	Route::post('product-size/bulk-delete', [ProductSizeController::class, 'bulk_product_size_delete']);

    // Subscribers
    Route::apiResource('subscribers', SubscriberController::class);
	Route::post('subscriber/bulk-delete', [SubscriberController::class, 'bulk_subscriber_delete']);
    // Tags
    Route::apiResource('tags', TagController::class);
	Route::post('tag/bulk-delete', [TagController::class, 'bulk_product_tag_delete']);
    // User Addresses
    Route::apiResource('user-addresses', UserAddressController::class);
	Route::post('user-addresse/bulk-delete', [UserAddressController::class, 'bulk_user_address_delete']);

    // Seasons
    Route::apiResource('seasons', SeasonController::class);
	Route::post('season/bulk-delete', [SeasonController::class, 'bulk_season_delete']);

    // Fabrics
    Route::apiResource('fabrics', FabricTypeController::class);
	Route::post('fabric/bulk-delete', [FabricTypeController::class, 'bulk_fabric_type_delete']);

    // Products
	Route::get('products/create', [ProductController::class, 'create']);
	Route::get('products/{id}/edit', [ProductController::class, 'edit']);
    Route::apiResource('products', ProductController::class);
	Route::post('product/bulk-delete', [ProductController::class, 'bulk_product_delete']);
	Route::post('/update-stock/{id}', [ProductController::class, 'update_stock']);
	

    Route::post('/variants', [ProductController::class, 'generate_variant']);
	Route::apiResource('site-products', FrontProductController::class);

    // Wishlist
    Route::apiResource('wishlists', WishlistController::class);
	
	//Route::apiResource('paypal-orders', PaypalBookingController::class);
	
	
	
	Route::get('/stock-alerts', [ProductStockAlertController::class, 'index']);
	Route::post('stock-alert/bulk-delete', [ProductStockAlertController::class, 'bulk_out_of_stock_delete']);
	
	

	
	Route::get('menu', [SiteMenuController::class, 'mega']);
	
	Route::apiResource('products/import',ProductImportController::class);
	
	Route::post('/apply-coupon', [CartController::class,'apply_coupon']);
	
	
	// DTDC Integration
	Route::apiResource('/test-consignment',ConsignmentController::class);
	Route::post('/test-bluedart', [ConsignmentController::class,'generateWaybill']);
	Route::post('/test-loginbluedart', [ConsignmentController::class,'bluedartLogin']);
	
	Route::apiResource('/shipment',ShipmentController::class);
	Route::get('/{shipment}/label', [ShipmentController::class, 'label']);
    Route::post('/{shipment}/cancel', [ShipmentController::class, 'cancel']);
    Route::post('/shipments/track', [BlueDartController::class, 'track']);
	Route::post('shipments/webhook', [ShipmentController::class,'webhook']);
	Route::post('/serviceability/check', [ShipmentController::class, 'checkServiceability']);
