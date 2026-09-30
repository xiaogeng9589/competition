<?php

namespace App\Helpers;

use Carbon\Carbon;

class IdCardHelper
{
    /**
     * 从身份证号中提取出生日期
     * 
     * @param string $idCard 身份证号（15位或18位）
     * @return string|null 出生日期（Y-m-d格式），无效返回null
     */
    public static function getBirthDateFromIdCard(string $idCard): ?string
    {
        $idCard = trim($idCard);
        $length = strlen($idCard);
        
        // 15位身份证号
        if ($length === 15) {
            $year = '19' . substr($idCard, 6, 2);
            $month = substr($idCard, 8, 2);
            $day = substr($idCard, 10, 2);
        }
        // 18位身份证号
        elseif ($length === 18) {
            $year = substr($idCard, 6, 4);
            $month = substr($idCard, 10, 2);
            $day = substr($idCard, 12, 2);
        }
        else {
            return null;
        }
        
        // 验证日期是否有效
        if (!checkdate((int)$month, (int)$day, (int)$year)) {
            return null;
        }
        
        return sprintf('%04d-%02d-%02d', $year, $month, $day);
    }
    
    /**
     * 从身份证号中提取性别
     * 
     * @param string $idCard 身份证号（15位或18位）
     * @return int|null 性别（1-男，2-女），无效返回null
     */
    public static function getGenderFromIdCard(string $idCard): ?int
    {
        $idCard = trim($idCard);
        $length = strlen($idCard);
        
        if ($length === 15) {
            // 15位身份证，第15位是性别码
            $genderCode = (int)substr($idCard, 14, 1);
        } elseif ($length === 18) {
            // 18位身份证，第17位是性别码
            $genderCode = (int)substr($idCard, 16, 1);
        } else {
            return null;
        }
        
        // 奇数为男，偶数为女
        return ($genderCode % 2 === 0) ? 2 : 1;
    }
    
    /**
     * 根据出生日期计算年龄
     * 
     * @param string $birthDate 出生日期（Y-m-d格式）
     * @return int 年龄
     */
    public static function calculateAge(string $birthDate): int
    {
        try {
            $birth = Carbon::parse($birthDate);
            $now = Carbon::now();
            return $birth->diffInYears($now);
        } catch (\Exception $e) {
            return 0;
        }
    }
    
    /**
     * 从身份证号直接计算年龄
     * 
     * @param string $idCard 身份证号（15位或18位）
     * @return int|null 年龄，无效返回null
     */
    public static function getAgeFromIdCard(string $idCard): ?int
    {
        $birthDate = self::getBirthDateFromIdCard($idCard);
        
        if ($birthDate === null) {
            return null;
        }
        
        return self::calculateAge($birthDate);
    }
    
    /**
     * 验证身份证号是否有效
     * 
     * @param string $idCard 身份证号
     * @return bool 是否有效
     */
    public static function validate(string $idCard): bool
    {
        $idCard = trim($idCard);
        $length = strlen($idCard);
        
        // 长度检查
        if ($length !== 15 && $length !== 18) {
            return false;
        }
        
        // 15位身份证号验证
        if ($length === 15) {
            // 检查是否全是数字
            if (!ctype_digit($idCard)) {
                return false;
            }
            
            // 验证出生日期
            $birthDate = self::getBirthDateFromIdCard($idCard);
            return $birthDate !== null;
        }
        
        // 18位身份证号验证
        if ($length === 18) {
            // 前17位必须是数字
            if (!ctype_digit(substr($idCard, 0, 17))) {
                return false;
            }
            
            // 最后一位可以是数字或X
            $lastChar = strtoupper(substr($idCard, 17, 1));
            if (!ctype_digit($lastChar) && $lastChar !== 'X') {
                return false;
            }
            
            // 验证出生日期
            $birthDate = self::getBirthDateFromIdCard($idCard);
            if ($birthDate === null) {
                return false;
            }
            
            // 验证校验码（可选，更严格的验证）
            return self::validateCheckCode($idCard);
        }
        
        return false;
    }
    
    /**
     * 验证18位身份证号的校验码
     * 
     * @param string $idCard 18位身份证号
     * @return bool 校验码是否正确
     */
    private static function validateCheckCode(string $idCard): bool
    {
        if (strlen($idCard) !== 18) {
            return false;
        }
        
        // 加权因子
        $weights = [7, 9, 10, 5, 8, 4, 2, 1, 6, 3, 7, 9, 10, 5, 8, 4, 2];
        // 校验码对应值
        $checkCodes = ['1', '0', 'X', '9', '8', '7', '6', '5', '4', '3', '2'];
        
        $sum = 0;
        for ($i = 0; $i < 17; $i++) {
            $sum += (int)$idCard[$i] * $weights[$i];
        }
        
        $mod = $sum % 11;
        $expectedCheckCode = $checkCodes[$mod];
        $actualCheckCode = strtoupper(substr($idCard, 17, 1));
        
        return $expectedCheckCode === $actualCheckCode;
    }
}
