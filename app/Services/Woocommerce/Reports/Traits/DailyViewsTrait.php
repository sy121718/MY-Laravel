<?php

namespace App\Services\Woocommerce\Reports\Traits;

/**
 * 每日浏览量数据处理工具 Trait
 * 
 * 职责：
 * - 计算总浏览量（所有日期的浏览量总和）
 * - 按天、周、月、年分组统计浏览量（通过参数控制）
 * - 处理 daily_views JSON 数据格式
 * 
 * 使用示例：
 * ```php
 * class MyService {
 *     use DailyViewsTrait;
 *     
 *     public function processViews($dailyViews) {
 *         $totalViews = $this->calculateTotalViews($dailyViews);
 *         $byDay = $this->groupViews($dailyViews, 'day');
 *         $byWeek = $this->groupViews($dailyViews, 'week');
 *         $byMonth = $this->groupViews($dailyViews, 'month');
 *         $byYear = $this->groupViews($dailyViews, 'year');
 *     }
 * }
 * ```
 */
trait DailyViewsTrait
{
	/**
	 * 解析 daily_views 数据（自动处理 JSON 字符串或数组）
	 * 
	 * @param mixed $dailyViews 每日浏览量数据，可以是 JSON 字符串或数组
	 * @return array|null 解析后的数组，无效数据返回 null
	 */
	protected function parseDailyViews($dailyViews): ?array
	{
		if (empty($dailyViews)) {
			return null;
		}

		// 如果是 JSON 字符串，先解码
		if (is_string($dailyViews)) {
			$decoded = json_decode($dailyViews, true);
			// 检查 JSON 解码是否成功
			if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
				return $decoded;
			}
			return null;
		}

		// 如果已经是数组，直接返回
		if (is_array($dailyViews)) {
			return $dailyViews;
		}

		return null;
	}

	/**
	 * 计算总浏览量（所有日期的浏览量总和）
	 * 
	 * @param mixed $dailyViews 每日浏览量数据，可以是 JSON 字符串或数组，格式：{"2025-11-13": 1, "2025-11-14": 2}
	 * @return int 总浏览量
	 */
	protected function calculateTotalViews($dailyViews): int
	{
		$parsed = $this->parseDailyViews($dailyViews);
		if (empty($parsed) || !is_array($parsed)) {
			return 0;
		}

		$total = 0;
		foreach ($parsed as $views) {
			$total += (int)$views;
		}

		return $total;
	}

	/**
	 * 按指定方式分组统计浏览量
	 * 
	 * @param mixed $dailyViews 每日浏览量数据，可以是 JSON 字符串或数组，格式：{"2025-11-13": 1, "2025-11-14": 2}
	 * @param string $groupBy 分组方式：'day'（按天）、'week'（按周）、'month'（按月）、'year'（按年），默认为 'day'
	 * @return array 分组后的统计数据
	 */
	protected function groupViews($dailyViews, string $groupBy = 'day'): array
	{
		$parsed = $this->parseDailyViews($dailyViews);
		if (empty($parsed) || !is_array($parsed)) {
			return [];
		}

		$result = [];

		foreach ($parsed as $date => $views) {
			// 验证日期格式
			if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
				continue;
			}

			try {
				$carbon = \Carbon\Carbon::parse($date);
				$key = $this->getGroupKey($carbon, $groupBy);
				
				if (!isset($result[$key])) {
					$result[$key] = 0;
				}
				$result[$key] += (int)$views;
			} catch (\Exception $e) {
				// 忽略无效日期
				continue;
			}
		}

		// 按分组键排序
		$this->sortGroupedResult($result, $groupBy);

		return $result;
	}

	/**
	 * 根据分组方式获取分组键
	 * 
	 * @param \Carbon\Carbon $carbon 日期对象
	 * @param string $groupBy 分组方式
	 * @return string 分组键
	 */
	private function getGroupKey(\Carbon\Carbon $carbon, string $groupBy): string
	{
		return match($groupBy) {
			'week' => $carbon->format('o') . '-W' . str_pad((string)$carbon->week, 2, '0', STR_PAD_LEFT), // ISO 8601 周格式：2025-W46
			'month' => $carbon->format('Y-m'), // 年-月格式：2025-11
			'year' => $carbon->format('Y'), // 年份格式：2025
			default => $carbon->format('Y-m-d'), // 默认按天：2025-11-13
		};
	}

	/**
	 * 对分组结果进行排序
	 * 
	 * @param array &$result 分组结果（引用传递）
	 * @param string $groupBy 分组方式
	 */
	private function sortGroupedResult(array &$result, string $groupBy): void
	{
		switch ($groupBy) {
			case 'week':
				// 按周排序（年份和周数）
				uksort($result, function($a, $b) {
					if (preg_match('/(\d{4})-W(\d{2})/', $a, $matchesA) && preg_match('/(\d{4})-W(\d{2})/', $b, $matchesB)) {
						$yearA = (int)$matchesA[1];
						$weekA = (int)$matchesA[2];
						$yearB = (int)$matchesB[1];
						$weekB = (int)$matchesB[2];
						
						if ($yearA !== $yearB) {
							return $yearA <=> $yearB;
						}
						return $weekA <=> $weekB;
					}
					return strcmp($a, $b);
				});
				break;
			default:
				// 按字符串排序（适用于 day, month, year）
				ksort($result);
				break;
		}
	}
}

