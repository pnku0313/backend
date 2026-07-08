<?php

namespace Database\Seeders;

use App\Models\Permission;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class PermissionsTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run()
    {
        $permissions = [
            'show_dashboard',

            'show_product',
            'create_product',
            'edit_product',
            'delete_product',
            'view_product',
            'bulk_delete_product',
            'export_product',
            'import_product',

            'show_main_categories',
            'create_main_categories',
            'edit_main_categories',
            'delete_main_categories',
            'bulk_delete_main_categories',

            'show_parent_categories',
            'create_parent_categories',
            'edit_parent_categories',
            'delete_parent_categories',
            'bulk_delete_parent_categories',

            'show_child_categories',
            'create_child_categories',
            'edit_child_categories',
            'delete_child_categories',
            'bulk_delete_child_categories',

            'show_product_tags',
            'create_product_tags',
            'edit_product_tags',
            'delete_product_tags',
            'bulk_delete_product_tags',

            'show_discounts',
            'create_discounts',
            'edit_discounts',
            'delete_discounts',
            'bulk_delete_discounts',

            'show_brands',
            'create_brands',
            'edit_brands',
            'delete_brands',
            'bulk_delete_brands',

            'show_variants_colors',
            'create_variants_colors',
            'edit_variants_colors',
            'delete_variants_colors',
            'bulk_delete_variants_colors',

            'show_variants_sizes',
            'create_variants_sizes',
            'edit_variants_sizes',
            'delete_variants_sizes',
            'bulk_delete_variants_sizes',

            'show_variants_seasons',
            'create_variants_seasons',
            'edit_variants_seasons',
            'delete_variants_seasons',
            'bulk_delete_variants_seasons',

            'show_variants_fabric',
            'create_variants_fabric',
            'edit_variants_fabric',
            'delete_variants_fabric',
            'bulk_delete_variants_fabric',
            
            'show_order',
            'view_order',
           'edit_order',
           'pdf_packaging_slip',
           'pdf_invoice',
           'delete_order',
           'bulk_delete_order',
            'export_order',
            'import_order',


            'show_customers',
            'view_customers',
           'edit_customers',
           'block_customers',
            'bulk_delete_customers',

            'show_review',
            'view_review',
           'delete_review',
           'block_review',
            'bulk_delete_review',

            
            'show_coupons',
            'create_coupons',
            'edit_coupons',
            'delete_coupons',
            'bulk_coupons',

            'show_content',
            
            'show_banners',
            'create_banners',
            'view_banners',
            'edit_banners',
            'delete_banners',
            'bulk_banners',

            'show_slider',
            'create_slider',
            'view_slider',
            'edit_slider',
            'delete_slider',
            'bulk_slider',
            
            'show_blog',
            'create_blog',
            'view_blog',
            'edit_blog',
            'delete_blog',
            'bulk_blog',

           'show_member',
           'view_member',
           'create_member',
           'edit_member',
           'delete_member',
           'bulk_delete_member',

           'show_reports',
           'export_reports',

            'show_roles',
            'create_roles',
            'edit_roles',
            'delete_roles',
            'bulk_roles',

            'show_permission',

            'show_general_settings',
            'edit_general_settings',

            'show_notification',
            'view_notification',
            'marks_as_read_notification',
            'delete_notification',
            'bulk_delete_notification',

            'show_out_of_stock',
            'edit_out_of_stock',

            'login_profile',
            'save_profile',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission]);
        }
    }
}
