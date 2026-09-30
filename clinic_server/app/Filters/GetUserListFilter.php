<?php

namespace App\Filters;

class GetUserListFilter extends QueryFilter
{
    /**
     * 按用户名筛选
     */
    public function username($value)
    {
        return $this->builder->where('username', 'like', "%{$value}%");
    }

    /**
     * 按真实姓名筛选
     */
    public function realName($value)
    {
        return $this->builder->where('real_name', 'like', "%{$value}%");
    }

    /**
     * 按手机号筛选
     */
    public function phone($value)
    {
        return $this->builder->where('phone', 'like', "%{$value}%");
    }

    /**
     * 按角色ID筛选
     */
    public function roleId($value)
    {
        return $this->builder->where('role_id', $value);
    }

    /**
     * 按诊所ID筛选
     */
    public function clinicId($value)
    {
        return $this->builder->where('clinic_id', $value);
    }

    /**
     * 按状态筛选
     */
    public function status($value)
    {
        return $this->builder->where('status', $value);
    }
}
