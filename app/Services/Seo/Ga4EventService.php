<?php

namespace App\Services\Seo;

use App\Models\ActivityLog;
use App\Models\AdminLog;
use App\Models\User;

/**
 * PRD 38: taksonomi event GA4.
 *
 * Queue berbasis session flash: event yang ditrack di request apa pun
 * (termasuk POST yang redirect) dirender sebagai gtag('event', ...) oleh
 * komponen <x-ga4> di respons berikutnya. Event yang dipicu dari console
 * (cron) tidak masuk queue — tidak ada browser penerima.
 */
class Ga4EventService
{
    /** Seluruh nama event PRD 38 (dokumentasi + guard typo). */
    public const TAXONOMY = [
        // User
        'sign_up', 'login', 'email_verified', 'role_upgraded_to_customer', 'crush_auto_deleted',
        'referral_click', 'referral_signup', 'referral_reward_given', 'guest_redirected_to_login',
        'reseller_apply',
        'view_limit_reached', 'spammer_added', 'spammer_unblocked', 'mvp_tier_upgraded',
        'user_state_changed', 'state_warning_h7_sent', 'blocked_user_unblocked', 'view_counter_reset',
        // Katalog
        'view_home', 'view_game_catalog', 'view_developer_catalog', 'view_product', 'search', 'view_page',
        'filter_applied', 'view_merch_category', 'view_penawaran_terbaik', 'view_terakhir_dilihat',
        'filter_price_applied', 'sort_changed', 'pagination_changed',
        // Transaksi
        'add_to_cart', 'view_cart', 'begin_checkout', 'add_payment_info', 'freeze_price',
        'purchase', 'upload_payment_proof', 'cart_reminder_sent', 'checkout_with_note',
        'download_invoice', 'order_hangus',
        // Koin & Voucher
        'coin_earned', 'coin_used', 'coin_expired', 'view_wallet', 'view_koin_saya',
        'view_undang_teman', 'view_voucher', 'use_voucher', 'voucher_expired',
        'birthday_reward_received',
        // Share
        'share_product', 'share_link_click', 'share_reward_granted', 'share_reward_skipped_non_id',
        'share_reward_skipped_reseller', 'share_reward_skipped_unverified',
        // Order
        'view_orders', 'view_order_detail', 'view_order_timeline', 'payment_method_viewed',
        'bulk_status_update', 'click_bayar_unggah_bukti',
        // Edukasi
        'view_cara_belanja_modal', 'click_cara_belanja_guide',
        // Referral Tracking
        'first_visit', 'referral_source_captured',
        // Bot & Security
        'bot_crawler_verified', 'bot_crawler_blocked', 'inject_data_used', 'forever_delete_used',
        // Admin
        'admin_download_packing_list', 'admin_download_shipping_label', 'admin_send_gift', 'admin_bulk_status_update',
        'admin_notification_clicked', 'admin_search_used',
        'admin_delete_product', 'admin_bulk_delete_product', 'admin_bulk_edit_weight',
        'admin_store_crud', 'admin_late_penalty_unlock', 'admin_hangus_permanent',
        'admin_cancel_split_batch',
        // Bell Notifikasi User
        'user_notification_received', 'user_notification_opened_dropdown',
        'user_notification_clicked', 'user_notification_mark_all_read',
        'user_notification_deleted', 'user_notification_view_all_page',
        'user_notification_filtered', 'user_notification_toast_shown', 'user_notification_toast_clicked',
    ];

    /**
     * Mirror ActivityLog (PRD 39.5) → event GA4.
     *
     * @var array<string, string>
     */
    public const ACTIVITY_MAP = [
        'register' => 'sign_up',
        'login' => 'login',
        'email_verified' => 'email_verified',
        'view_home' => 'view_home',
        'view_page' => 'view_page',
        'view_product' => 'view_product',
        'search' => 'search',
        'add_to_cart' => 'add_to_cart',
        'remove_from_cart' => 'remove_from_cart',
        'order_created' => 'freeze_price',
        'upload_payment_proof' => 'upload_payment_proof',
        'view_wallet' => 'view_wallet',
        'view_koin_saya' => 'view_koin_saya',
        'view_undang_teman' => 'view_undang_teman',
        'use_coin' => 'coin_used',
        'use_voucher' => 'use_voucher',
        'share_product' => 'share_product',
        'download_invoice' => 'download_invoice',
        'state_changed' => 'user_state_changed',
        'view_counter_reset' => 'view_counter_reset',
        'blocked_user_unblocked' => 'blocked_user_unblocked',
        'spammer_blocked' => 'spammer_added',
        'bot_crawler_verified' => 'bot_crawler_verified',
        'view_notifications' => 'user_notification_view_all_page',
    ];

    /**
     * Mirror AdminLog (model + action) → event GA4 admin.
     *
     * @var array<string, string>
     */
    public const ADMIN_MODEL_MAP = [
        'Product' => 'admin_delete_product',
        'Order' => 'admin_bulk_status_update',
        'Store' => 'admin_store_crud',
        'User' => 'admin_send_gift',
        'SplitBoxBatch' => 'admin_cancel_split_batch',
    ];

    public function track(string $event, array $params = [], ?User $user = null): void
    {
        if (app()->runningInConsole()) {
            // Backlog #23: event cron tidak punya browser penerima — dikirim
            // server-side lewat Measurement Protocol (bila settings terisi).
            $mpUser = $user ?? auth()->user();

            if ($mpUser instanceof User) {
                app(Ga4MeasurementProtocolService::class)->send($mpUser, $event, $params);
            }

            return;
        }

        if (! config('session.driver')) {
            return;
        }

        $queue = session('ga4_events', []);
        $queue[] = ['name' => $event, 'params' => $params];

        // Batasi queue supaya satu kunjungan tidak membanjiri gtag.
        session()->put('ga4_events', array_slice($queue, -30));
    }

    /** Event yang tertunda untuk dirender <x-ga4> (mengosongkan queue). */
    public function pull(): array
    {
        if (app()->runningInConsole() || ! config('session.driver')) {
            return [];
        }

        $queue = session('ga4_events', []);
        session()->forget('ga4_events');

        return array_values(array_filter($queue, fn ($e) => is_string($e['name'] ?? null)));
    }

    /**
     * Mirror otomatis dari ActivityLog::record() — event GA4 mengikuti
     * aktivitas yang sudah tercatat (PRD 38 ↔ 39.5).
     */
    public function trackFromActivity(ActivityLog $log): void
    {
        $event = self::ACTIVITY_MAP[$log->action] ?? null;

        if ($event === null) {
            return;
        }

        $this->track($event, [
            'description' => $log->description,
            'url_path' => parse_url((string) ($log->url ?? ''), PHP_URL_PATH) ?: '/',
        ]);
    }

    /** Mirror otomatis dari AdminLog::record() — event admin_*. */
    public function trackFromAdminLog(AdminLog $log): void
    {
        $model = (string) ($log->model ?? '');
        $event = null;

        if ($model === 'Product' && in_array($log->action, ['bulk_delete', 'bulk_destroy', 'delete_all'], true)) {
            $event = 'admin_bulk_delete_product';
        } elseif ($model === 'Order') {
            $event = 'admin_bulk_status_update';
        } elseif (isset(self::ADMIN_MODEL_MAP[$model])) {
            $event = self::ADMIN_MODEL_MAP[$model];
        }

        if ($event !== null) {
            $this->track($event, ['action' => $log->action, 'model' => $model]);
        }
    }
}
