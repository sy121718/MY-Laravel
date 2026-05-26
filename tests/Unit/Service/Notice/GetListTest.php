<?php

declare(strict_types=1);

namespace Tests\Unit\Service\Notice;

use Tests\TestCase;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use App\Service\Notice\GetList;
use App\Models\Notice\NoticeModel;

/**
 * Notice GetList 单元测试
 */
class GetListTest extends TestCase
{

    protected function setUp(): void
    {
        parent::setUp();
        // 清空表，确保测试隔离
        NoticeModel::query()->delete();
    }

    /**
     * 测试获取通知列表 - 基本场景
     */
    public function test_get_notice_list_success(): void
    {
        NoticeModel::factory()->count(15)->create([
            'status' => 0,
        ]);

        $action = app(GetList::class);
        $result = $action->handle(['limit' => 10]);

        $this->assertTrue($result->total() >= 15);
        $this->assertEquals(10, $result->perPage());
        $this->assertEquals(1, $result->currentPage());
    }

    /**
     * 测试获取通知列表 - 带搜索
     */
    public function test_get_notice_list_with_search(): void
    {
        NoticeModel::factory()->create([
            'title' => '重要通知：系统升级',
            'content' => '系统将于今晚升级',
            'status' => 0,
        ]);

        NoticeModel::factory()->create([
            'title' => '普通通知',
            'content' => '这是一条普通通知',
            'status' => 0,
        ]);

        $action = app(GetList::class);
        $result = $action->handle(['search' => '重要']);

        $this->assertTrue($result->total() >= 1);
        $this->assertEquals('重要通知：系统升级', $result->first()->title);
    }

    /**
     * 测试获取通知列表 - 按状态筛选
     */
    public function test_get_notice_list_with_status_filter(): void
    {
        // 先清空表，确保没有遗留数据
        NoticeModel::query()->delete();

        NoticeModel::factory()->count(5)->create(['status' => 0]);
        NoticeModel::factory()->count(3)->published()->create();
        NoticeModel::factory()->count(2)->withdrawn()->create();

        // 验证数据创建
        $this->assertEquals(10, NoticeModel::count());
        $this->assertEquals(5, NoticeModel::where('status', 0)->count());
        $this->assertEquals(3, NoticeModel::where('status', 1)->count());
        $this->assertEquals(2, NoticeModel::where('status', 2)->count());

        $action = app(GetList::class);

        // 测试草稿状态
        $draftResult = $action->handle(['status' => 0]);
        $this->assertEquals(5, $draftResult->total());

        // 测试已发布状态
        $publishedResult = $action->handle(['status' => 1]);
        $this->assertEquals(3, $publishedResult->total());

        // 测试已撤回状态
        $withdrawnResult = $action->handle(['status' => 2]);
        $this->assertEquals(2, $withdrawnResult->total());
    }

    /**
     * 测试获取通知列表 - 按类型筛选
     */
    public function test_get_notice_list_with_type_filter(): void
    {
        // 清空表，确保没有其他测试的数据
        NoticeModel::query()->delete();

        NoticeModel::factory()->count(3)->create([
            'notice_type' => 1,
            'status' => 0,
        ]);

        NoticeModel::factory()->count(2)->create([
            'notice_type' => 2,
            'status' => 0,
        ]);

        NoticeModel::factory()->create([
            'notice_type' => 3,
            'status' => 0,
        ]);

        $action = app(GetList::class);

        $systemResult = $action->handle(['notice_type' => 1]);
        $this->assertEquals(3, $systemResult->total());

        $announcementResult = $action->handle(['notice_type' => 2]);
        $this->assertEquals(2, $announcementResult->total());

        $urgentResult = $action->handle(['notice_type' => 3]);
        $this->assertEquals(1, $urgentResult->total());
    }

    /**
     * 测试获取通知列表 - 排序
     */
    public function test_get_notice_list_ordering(): void
    {
        NoticeModel::factory()->create([
            'title' => '普通通知',
            'is_top' => 0,
            'publish_time' => now(),
            'status' => 1,
        ]);

        NoticeModel::factory()->published()->create([
            'title' => '置顶通知',
            'is_top' => 1,
        ]);

        NoticeModel::factory()->published()->create([
            'title' => '最新通知',
            'is_top' => 0,
        ]);

        $action = app(GetList::class);
        $result = $action->handle([]);

        // 置顶通知应该在最前面
        $this->assertEquals('置顶通知', $result->first()->title);
    }

    /**
     * 测试获取通知列表 - 分页
     */
    public function test_get_notice_list_pagination(): void
    {
        // 清空表，确保没有其他测试的数据
        NoticeModel::query()->delete();

        NoticeModel::factory()->count(25)->create([
            'status' => 0,
        ]);

        $action = app(GetList::class);

        // 第一页
        $page1 = $action->handle(['page' => 1, 'limit' => 10]);
        $this->assertEquals(10, $page1->count());
        $this->assertEquals(1, $page1->currentPage());

        // 第二页
        $page2 = $action->handle(['page' => 2, 'limit' => 10]);
        $this->assertEquals(10, $page2->count());

        // 第三页
        $page3 = $action->handle(['page' => 3, 'limit' => 10]);
        $this->assertEquals(5, $page3->count());
    }

    /**
     * 测试获取通知列表 - 内容搜索
     */
    public function test_get_notice_list_search_content(): void
    {
        NoticeModel::factory()->create([
            'title' => '通知标题',
            'content' => '这是包含特殊关键词的内容',
            'status' => 0,
        ]);

        NoticeModel::factory()->create([
            'title' => '其他通知',
            'content' => '普通内容',
            'status' => 0,
        ]);

        $action = app(GetList::class);
        $result = $action->handle(['search' => '特殊关键词']);

        $this->assertEquals(1, $result->total());
        $this->assertEquals('通知标题', $result->first()->title);
    }

    /**
     * 测试获取通知列表 - 空结果
     */
    public function test_get_notice_list_empty_result(): void
    {
        $action = app(GetList::class);
        $result = $action->handle(['search' => '不存在的通知']);

        $this->assertEquals(0, $result->total());
        $this->assertCount(0, $result->items());
    }

    /**
     * 测试获取通知列表 - 加载关联关系
     */
    public function test_get_notice_list_with_relations(): void
    {
        $notice = NoticeModel::factory()->create([
            'title' => '测试通知',
            'status' => 0,
            'create_by' => 1,
        ]);

        $action = app(GetList::class);
        $result = $action->handle([]);

        $firstNotice = $result->first();
        $this->assertTrue($firstNotice->relationLoaded('creator'));
        $this->assertTrue($firstNotice->relationLoaded('updater'));
        $this->assertTrue($firstNotice->relationLoaded('targets'));
    }

    /**
     * 测试获取通知列表 - 组合筛选条件
     */
    public function test_get_notice_list_with_multiple_filters(): void
    {
        NoticeModel::factory()->count(3)->create([
            'notice_type' => 1,
            'status' => 0,
            'is_top' => 0,
        ]);

        NoticeModel::factory()->create([
            'notice_type' => 1,
            'status' => 0,
            'is_top' => 1,
            'title' => '系统置顶通知',
        ]);

        NoticeModel::factory()->create([
            'notice_type' => 2,
            'status' => 0,
            'is_top' => 1,
            'title' => '公告置顶通知',
        ]);

        $action = app(GetList::class);

        // 筛选系统类型、草稿状态、置顶
        $result = $action->handle([
            'notice_type' => 1,
            'status' => 0,
        ]);

        $this->assertEquals(4, $result->total());
    }

    /**
     * 测试获取通知列表 - 默认限制
     */
    public function test_get_notice_list_default_limit(): void
    {
        NoticeModel::factory()->count(20)->create([
            'status' => 0,
        ]);

        $action = app(GetList::class);
        $result = $action->handle([]);

        $this->assertEquals(15, $result->perPage()); // 默认每页15条
    }

    /**
     * 测试获取通知列表 - 自定义限制
     */
    public function test_get_notice_list_custom_limit(): void
    {
        NoticeModel::factory()->count(30)->create([
            'status' => 0,
        ]);

        $action = app(GetList::class);
        $result = $action->handle(['limit' => 5]);

        $this->assertEquals(5, $result->perPage());
        $this->assertEquals(5, $result->count());
    }
}
