<?php

namespace App\Services\Woocommerce\Reports\Traits;

/**
 * 分页工具 Trait
 * 
 * 职责：
 * - 对数组或集合进行手动分页
 * - 返回与 Laravel 分页器兼容的数据结构
 * - 支持自定义分页参数
 * 
 * 使用示例：
 * ```php
 * class MyService {
 *     use PaginationTrait;
 *     
 *     public function getData() {
 *         $items = [...];
 *         $result = $this->paginate($items, $page, $perPage);
 *         return $result;
 *     }
 * }
 * ```
 */
trait PaginationTrait
{
	/**
	 * 对数据进行分页处理（Laravel 标准格式）
	 * 
	 * @param array $items 要分页的数据数组
	 * @param int $limit 每页条数（默认15）
	 * @param array $columns 要返回的列（此参数为兼容 Laravel，内存分页不使用）
	 * @param string $pageName 分页参数名（默认 'page'）
	 * @param int|null $page 当前页码（从1开始，默认从请求参数获取）
	 * @return array 包含分页数据和分页信息的完整数组
	 */
	public function paginate(
		array $items,
		int $limit = 15,
		array $columns = ['*'],
		string $pageName = 'page',
		?int $page = null
	): array {
		// 如果没有指定页码，从请求参数中获取
		if ($page === null) {
			$page = (int) request()->input($pageName, 1);
		}

		// 验证参数
		$page = max(1, $page);
		$limit = max(1, $limit);

		// 计算总条数
		$total = count($items);

		// 计算总页数
		$lastPage = (int) ceil($total / $limit);

		// 验证当前页码
		$page = min($page, max(1, $lastPage));

		// 计算起始位置
		$from = ($page - 1) * $limit;
		$to = $from + $limit;

		// 获取当前页的数据
		$data = array_slice($items, $from, $limit);

		// 构建分页链接
		$path = request()->getPathInfo();
		$query = request()->query();
		$baseUrl = $path . '?' . http_build_query($query);

		// 返回分页数据
		return [
			'current_page' => $page,
			'from' => $total > 0 ? $from + 1 : 0,
			'to' => min($to, $total),
			'total' => $total,
			'per_page' => $limit,
			'last_page' => $lastPage,
			'first_page_url' => $path . '?' . http_build_query(array_merge($query, [$pageName => 1])),
			'last_page_url' => $path . '?' . http_build_query(array_merge($query, [$pageName => $lastPage])),
			'next_page_url' => $page < $lastPage ? $path . '?' . http_build_query(array_merge($query, [$pageName => $page + 1])) : null,
			'prev_page_url' => $page > 1 ? $path . '?' . http_build_query(array_merge($query, [$pageName => $page - 1])) : null,
			'path' => $path,
			'data' => $data,
		];
	}

}
