-- ========================================
-- 清理会话表中的历史无效会话（status=0）
-- ========================================
-- 说明：
-- 1. 由于现在改为物理删除会话，sys_admin_sessions 表只保存活跃会话
-- 2. 所有登录/登出历史已记录在 sys_login_log 表中
-- 3. 运行此脚本前请备份数据库！
-- 4. 此脚本可定期执行，清理历史遗留的 status=0 记录
-- ========================================

-- 查看要删除的记录统计
SELECT 
    COUNT(*) as inactive_count,
    MIN(login_time) as earliest_login,
    MAX(login_time) as latest_login
FROM sys_admin_sessions
WHERE status = 0;

-- 如果确认要删除，请取消下面注释并执行：
-- DELETE FROM sys_admin_sessions WHERE status = 0;

-- 验证清理结果（应该只剩下 status=1 的记录）
SELECT 
    status,
    COUNT(*) as count
FROM sys_admin_sessions
GROUP BY status;

