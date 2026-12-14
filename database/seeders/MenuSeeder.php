<?php

namespace Database\Seeders;

use App\Enums\MenuItemType;
use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\Page;
use Illuminate\Database\Seeder;

/**
 * Tạo 2 menu hệ thống (header, footer). Menu còn trống thì thêm các mục mặc định
 * (trỏ tới trang hệ thống / trang danh sách — tên tự lấy theo trang, không bịa nội dung).
 * Chạy lại không ghi đè menu đã có mục.
 *   php artisan db:seed --class=MenuSeeder
 */
class MenuSeeder extends Seeder
{
    public function run(): void
    {
        $defaults = [
            'header' => [
                [MenuItemType::Home],
                [MenuItemType::ProductsIndex, null, true],
                [MenuItemType::Page, 'about'],
                [MenuItemType::Page, 'oem'],
                [MenuItemType::Page, 'export'],
                [MenuItemType::NewsIndex, null, true],
                [MenuItemType::Page, 'contact'],
            ],
            'footer' => [
                [MenuItemType::Page, 'about'],
                [MenuItemType::Page, 'quality'],
                [MenuItemType::Page, 'dealer'],
                [MenuItemType::Page, 'pricing'],
                [MenuItemType::Page, 'privacy'],
                [MenuItemType::Page, 'contact'],
            ],
        ];

        foreach (Menu::SYSTEM_MENUS as $key => $info) {
            $menu = Menu::query()->firstOrCreate(['key' => $key], ['name' => $info['name']]);

            if ($menu->items()->exists()) {
                $this->command?->line("Menu \"{$key}\" đã có mục → giữ nguyên.");

                continue;
            }

            $count = 0;
            foreach ($defaults[$key] as $position => $row) {
                [$type, $pageKey, $showChildren] = $row + [null, null, false];

                $page = $pageKey ? Page::system($pageKey) : null;
                if ($pageKey && ! $page) {
                    continue;
                }

                $item = new MenuItem([
                    'menu_id' => $menu->id,
                    'type' => $type,
                    'linkable_id' => $page?->id,
                    'show_children' => $showChildren,
                    'sort_order' => $position + 1,
                ]);
                foreach (['vi', 'en'] as $locale) {
                    $item->translateOrNew($locale)->fill(['label' => null, 'url' => null, 'is_visible' => true]);
                }
                $item->save();
                $count++;
            }

            $this->command?->info("Menu \"{$key}\": đã thêm {$count} mục mặc định.");
        }
    }
}
