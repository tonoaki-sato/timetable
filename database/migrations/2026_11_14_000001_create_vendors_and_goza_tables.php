<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. 永続出店者マスターテーブル（拡張版）
        Schema::create('vendors', function (Blueprint $table) {
            $table->id();
            $table->string('name')->comment('屋号・団体名（事業者名・店舗名・団体名）');
            $table->string('name_kana', 255)->nullable()->comment('よみ（カナ）');
            $table->string('member_type', 20)->default('general')->index()->comment('区分: member(加盟店), general(一般)');
            $table->boolean('is_roadside')->default(false)->index()->comment('商店街沿道店舗フラグ');
            $table->string('roadside_landmark', 255)->nullable()->comment('沿道位置目安（例: ○○ビル前）');
            $table->string('contact_person')->nullable()->comment('窓口担当者名・出店責任者');
            $table->string('contact', 50)->nullable()->comment('電話番号等連絡先');
            $table->string('email', 255)->nullable()->comment('メールアドレス');
            $table->string('contact_method', 20)->default('email')->comment('優先連絡手段: email/phone_only/fax');
            $table->string('address', 500)->nullable()->comment('住所');
            $table->boolean('is_watchlisted')->default(false)->index()->comment('要注意・出禁フラグ');
            $table->text('notes')->nullable()->comment('恒久特記事項・備考');
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();
        });

        // 2. 随時改定 現行出店料マスター
        Schema::create('goza_fee_masters', function (Blueprint $table) {
            $table->id();
            $table->string('booth_category', 40)->unique()->comment('店舗区分キー: general/food_prepackaged/food_onsite_cooking');
            $table->string('display_label', 100)->comment('表示名称');
            $table->unsignedInteger('member_first_unit_fee')->comment('現行: 加盟店1区画目単価');
            $table->unsignedInteger('member_extra_unit_fee')->comment('現行: 加盟店2区画目以降単価');
            $table->unsignedInteger('general_unit_fee')->comment('現行: 一般単価');
            $table->date('revised_at')->nullable()->comment('最終改定日');
            $table->string('revision_note', 255)->nullable()->comment('時世改定メモ');
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();
        });

        // 3. 随時改定 ござ市貸出品単価マスター（equipments とは 1:N）
        Schema::create('goza_rental_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('equipment_id')->constrained('equipments')->cascadeOnDelete()->comment('資機材マスターID（非UNIQUE: 1:N可）');
            $table->foreignId('bundled_rental_item_id')->nullable()->constrained('goza_rental_items')->nullOnDelete()->comment('基本セット付属貸出品ID（例: タープテント→タープテント用三方幕）');
            $table->string('item_role', 30)->default('other')->index()->comment('ござ市業務役割: tarp_tent/screen/weight/table/chair/other');
            $table->string('name', 100)->comment('貸出品表示名');
            $table->unsignedInteger('unit_price')->comment('現行: 1単位あたり貸出単価（2日分込み）');
            $table->unsignedSmallInteger('unit_pack_size')->default(1)->comment('在庫換算係数（1貸出単位あたりの実数・デフォルト1）');
            $table->string('unit_label', 20)->default('個')->comment('貸出表示単位（個/張/枚/台/脚/組等）');
            $table->string('description', 500)->nullable()->comment('単位・運用ガイドメモ');
            $table->boolean('is_active')->default(true)->comment('現行貸出受付中フラグ');
            $table->unsignedInteger('display_order')->default(0)->comment('表示順');
            $table->date('revised_at')->nullable()->comment('最終改定日');
            $table->string('revision_note', 255)->nullable()->comment('時世改定メモ');
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->index(['is_active', 'display_order']);
        });

        // 4. 随時改定 その他料金設定（追加ゴミ袋単価等）
        Schema::create('goza_pricing_settings', function (Blueprint $table) {
            $table->id();
            $table->string('setting_key', 50)->unique()->comment('設定キー');
            $table->string('label', 100)->comment('設定名');
            $table->unsignedInteger('amount')->comment('現行単価');
            $table->date('revised_at')->nullable()->comment('最終改定日');
            $table->string('revision_note', 255)->nullable()->comment('時世改定メモ');
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();
        });

        // 5. 開催回別 出店者評価履歴
        Schema::create('vendor_evaluations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vendor_id')->constrained('vendors')->cascadeOnDelete();
            $table->foreignId('festival_edition_id')->constrained('festival_editions')->cascadeOnDelete();
            $table->string('grade', 20)->comment('評価ランク: good(○)/normal(●)/caution(★)');
            $table->json('issue_tags')->nullable()->comment('悪い点タグ配列');
            $table->text('notes')->nullable()->comment('振り返り・悪い点メモ');
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->unique(['vendor_id', 'festival_edition_id'], 'vendor_eval_vendor_edition_unique');
        });

        // 6. 出店者間 相性・配置関係（avoid / prefer_adjacent）
        Schema::create('vendor_relations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vendor_id')->constrained('vendors')->cascadeOnDelete();
            $table->foreignId('related_vendor_id')->constrained('vendors')->cascadeOnDelete();
            $table->string('relation_type', 30)->comment('関係種別: avoid(相性NG)/prefer_adjacent(隣接希望)');
            $table->text('reason')->nullable()->comment('理由メモ');
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->unique(['vendor_id', 'related_vendor_id'], 'vendor_relations_pair_unique');
        });

        // 7. ござ市 申込台帳
        Schema::create('goza_applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('festival_edition_id')->constrained('festival_editions')->cascadeOnDelete();
            $table->foreignId('vendor_id')->nullable()->constrained('vendors')->nullOnDelete();
            $table->string('application_code', 40)->unique()->comment('申込番号');
            $table->string('source', 30)->default('manual')->comment('受付経路: external_web/external_manual/manual');
            $table->string('external_csv_id', 64)->nullable()->comment('取込元CSVのID');
            $table->string('member_type', 20)->default('general')->comment('申込時会員区分: member/general');
            $table->string('proxy_name', 255)->nullable()->comment('代理者名');
            $table->unsignedSmallInteger('expected_staff_count')->nullable()->comment('出店予定人数');
            $table->boolean('participant_list_submitted')->default(false)->comment('参加者名簿提出済');
            $table->text('participant_names')->nullable()->comment('参加者氏名一覧');
            $table->string('recommender_name', 255)->nullable()->comment('紹介者・推薦店名');
            $table->string('items_summary', 255)->nullable()->comment('販売品目');
            $table->text('item_details')->nullable()->comment('詳細説明');
            $table->string('food_hygiene_type', 30)->default('none')->comment('衛生区分: none/prepackaged/onsite_cooking');
            $table->string('food_manager_name', 255)->nullable()->comment('食品取扱責任者');
            $table->string('food_manager_phone', 50)->nullable()->comment('食品取扱当日連絡先');
            $table->text('cooking_process_notes')->nullable()->comment('下処理・調理方法');
            $table->boolean('has_in_store_handwash')->default(false)->comment('自店舗内手洗い対応可');
            $table->boolean('food_labeling_confirmed')->default(false)->comment('食品表示5項目確認済');
            $table->boolean('ng_food_checked')->default(false)->comment('NG食品非該当確認済');
            $table->string('fire_usage_type', 30)->default('none')->comment('火気区分: none/electricity_only/fire');
            $table->boolean('is_own_storefront')->default(false)->comment('自店舗前出店フラグ');
            $table->text('heating_equipment_details')->nullable()->comment('加熱機器・熱量・台数・燃料');
            $table->boolean('needs_three_side_screen')->default(false)->comment('三方幕必要フラグ');
            $table->boolean('brings_own_screen')->default(false)->comment('三方幕自前持込フラグ');
            $table->boolean('agreed_rules')->default(false)->comment('出店規則19項目同意');
            $table->decimal('total_booth_units', 4, 1)->default(1.0)->comment('合計区画数（0.5刻み）');
            $table->unsignedInteger('booth_fee_subtotal')->default(0)->comment('出店料小計');
            $table->unsignedInteger('rental_fee_subtotal')->default(0)->comment('備品料小計');
            $table->integer('fee_adjustment')->default(0)->comment('特例個別調整額');
            $table->string('adjustment_reason', 255)->nullable()->comment('調整理由');
            $table->unsignedInteger('total_fee')->default(0)->comment('請求合計金額（確定）');
            $table->unsignedTinyInteger('priority_rank')->nullable()->comment('優先ランク(1〜5)');
            $table->string('status', 30)->default('received')->index()->comment('審査ステータス');
            $table->boolean('is_confirmed')->default(false)->index()->comment('管理側確認済フラグ');
            $table->string('notification_status', 30)->default('pending')->comment('結果通知状態: pending/sent/called');
            $table->dateTime('notified_at')->nullable()->comment('結果通知日時');
            $table->text('consultation_memo')->nullable()->comment('ご相談メモ・配置希望');
            $table->dateTime('applied_at')->nullable()->comment('申込日時');
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->unique(['festival_edition_id', 'external_csv_id'], 'goza_app_edition_external_csv_unique');
            $table->index(['festival_edition_id', 'status']);
        });

        // 8. ござ市 申込明細行（複数区分混在対応・単価スナップショット）
        Schema::create('goza_application_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('goza_application_id')->constrained('goza_applications')->cascadeOnDelete();
            $table->string('booth_category', 40)->comment('区分: general/food_prepackaged/food_onsite_cooking');
            $table->decimal('booth_units', 4, 1)->default(1.0)->comment('区画数（0.5刻み）');
            $table->unsignedInteger('unit_fee')->default(0)->comment('申込時適用単価スナップショット');
            $table->unsignedInteger('subtotal_fee')->default(0)->comment('明細小計');
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();
        });

        // 9. ござ市 申込貸出備品明細（2日分込み契約・単価/単位スナップショット）
        Schema::create('goza_application_equipments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('goza_application_id')->constrained('goza_applications')->cascadeOnDelete();
            $table->foreignId('goza_rental_item_id')->constrained('goza_rental_items')->restrictOnDelete();
            $table->unsignedSmallInteger('requested_qty')->default(0)->comment('希望数量');
            $table->unsignedSmallInteger('bundled_qty')->default(0)->comment('親品目セット包含無料数量スナップショット');
            $table->unsignedInteger('unit_price')->default(0)->comment('申込時単価（2日分込みスナップショット）');
            $table->unsignedSmallInteger('unit_pack_size')->default(1)->comment('申込時在庫換算係数スナップショット');
            $table->string('unit_label', 20)->default('個')->comment('申込時表示単位スナップショット');
            $table->unsignedInteger('subtotal_fee')->default(0)->comment('小計（2日分込み）');
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->unique(['goza_application_id', 'goza_rental_item_id'], 'goza_app_equip_unique');
        });

        // 10. ござ市 日別備品引渡・返却履歴（1日目返却→2日目再貸出対応）
        Schema::create('goza_day_equipment_handovers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('goza_application_equipment_id')
                ->constrained('goza_application_equipments', indexName: 'fk_goza_handover_app_equip')
                ->cascadeOnDelete();
            $table->foreignId('timetable_id')->constrained('timetables')->cascadeOnDelete();
            $table->unsignedSmallInteger('delivered_qty')->default(0)->comment('当日引渡済数量');
            $table->dateTime('delivered_at')->nullable()->comment('引渡時刻');
            $table->unsignedSmallInteger('returned_qty')->default(0)->comment('当日返却済数量');
            $table->dateTime('returned_at')->nullable()->comment('返却時刻');
            $table->string('condition_notes', 500)->nullable()->comment('破損・未返却メモ');
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->unique(['goza_application_equipment_id', 'timetable_id'], 'goza_day_equip_handover_unique');
        });

        // 11. ござ市 消火器配布計画・配布回収実績（運行日単位）
        Schema::create('goza_extinguisher_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('timetable_id')->constrained('timetables')->cascadeOnDelete();
            $table->string('extinguisher_code', 30)->comment('消火器管理番号（EX-01等）');
            $table->string('allocation_type', 20)->default('single')->comment('配布区分: single/shared_pair');
            $table->string('distribution_status', 20)->default('planned')->comment('状態: planned/distributed/collected');
            $table->dateTime('distributed_at')->nullable()->comment('設営確認時ブース持参配布時刻');
            $table->dateTime('collected_at')->nullable()->comment('終了時回収時刻');
            $table->text('notes')->nullable()->comment('設置・共用メモ');
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->unique(['timetable_id', 'extinguisher_code'], 'goza_extinguisher_timetable_code_unique');
        });

        // 12. ござ市 当日受付・集金・ゴミ袋・設営確認
        Schema::create('goza_day_checkins', function (Blueprint $table) {
            $table->id();
            $table->foreignId('goza_application_id')->constrained('goza_applications')->cascadeOnDelete();
            $table->foreignId('timetable_id')->constrained('timetables')->cascadeOnDelete();
            $table->string('attendance_status', 20)->default('expected')->comment('出欠状態: expected/checked_in/cancelled/no_show');
            $table->dateTime('checked_in_at')->nullable()->comment('受付時刻');
            $table->unsignedInteger('collected_amount')->default(0)->comment('当日現金集金額');
            $table->boolean('payment_completed')->default(false)->comment('集金完了フラグ');
            $table->boolean('permit_issued')->default(false)->comment('出店許可証交付済');
            $table->boolean('base_garbage_bags_issued')->default(false)->comment('支給45L×2交付済');
            $table->unsignedSmallInteger('extra_bag_45l_qty')->default(0)->comment('追加45L販売枚数');
            $table->unsignedInteger('extra_bag_45l_unit_price')->default(0)->comment('販売時45L単価スナップショット');
            $table->unsignedSmallInteger('extra_bag_70l_qty')->default(0)->comment('追加70L販売枚数');
            $table->unsignedInteger('extra_bag_70l_unit_price')->default(0)->comment('販売時70L単価スナップショット');
            $table->unsignedInteger('extra_bag_sales_amount')->default(0)->comment('追加ゴミ袋売上合計');
            $table->boolean('weight_checked')->default(false)->comment('ウエイト防風確認済');
            $table->boolean('screen_checked')->default(false)->comment('三方幕確認済');
            $table->boolean('permit_displayed')->default(false)->comment('許可証掲示確認済');
            $table->text('notes')->nullable()->comment('当日受付メモ');
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->unique(['goza_application_id', 'timetable_id'], 'goza_day_checkin_app_timetable_unique');
        });

        // 13. ござ市 開催中ルール違反・インシデント記録
        Schema::create('goza_incidents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('goza_application_id')->constrained('goza_applications')->cascadeOnDelete();
            $table->foreignId('timetable_id')->constrained('timetables')->cascadeOnDelete();
            $table->string('category', 40)->comment('違反種別');
            $table->string('severity', 20)->default('warning')->comment('重要度: info/warning/critical');
            $table->text('description')->comment('事象・指導内容');
            $table->dateTime('occurred_at')->comment('発生時刻');
            $table->foreignId('reported_by')->nullable()->constrained('users')->nullOnDelete()->comment('記録者ユーザーID');
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->index(['timetable_id', 'severity']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('goza_incidents');
        Schema::dropIfExists('goza_day_checkins');
        Schema::dropIfExists('goza_extinguisher_allocations');
        Schema::dropIfExists('goza_day_equipment_handovers');
        Schema::dropIfExists('goza_application_equipments');
        Schema::dropIfExists('goza_application_lines');
        Schema::dropIfExists('goza_applications');
        Schema::dropIfExists('vendor_relations');
        Schema::dropIfExists('vendor_evaluations');
        Schema::dropIfExists('goza_pricing_settings');
        Schema::dropIfExists('goza_rental_items');
        Schema::dropIfExists('goza_fee_masters');
        Schema::dropIfExists('vendors');
    }
};
