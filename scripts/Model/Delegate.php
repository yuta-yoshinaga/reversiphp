<?php

////////////////////////////////////////////////////////////////////////////////
///	@file			Delegate.php
///	@brief			デリゲートクラス実装ファイル
///	@author			Yuta Yoshinaga
///	@date			2018.03.02
///	$Version:		$
///	$Revision:		$
///
/// Copyright (c) 2018 Yuta Yoshinaga.
///
/// This software is released under the MIT License. See LICENSE.
///
////////////////////////////////////////////////////////////////////////////////

/// @brief コールバックを管理して呼び出すクラス
class Delegate
{
    /// @brief 登録されたコールバック一覧
    protected $callbacks = [];

    /**
     * Add callback function
     * @param callable $callback
     * @return $this
     */
    public function add(callable $callback)
    {
        $this->callbacks[] = $callback;
        return $this;
    }

    /**
     * Remove callback function
     * @param callable $callback
     * @return $this
     */
    public function remove(callable $callback)
    {
        foreach ( $this->callbacks as $key => $_callback )
        {
            if ( $callback == $_callback )
            {
                unset($this->callbacks[$key]);
                return $this;
            }
        }
        return $this;
    }

    /**
     * Invoke callback functions
     * @return mixed
     */
    public function __invoke()
    {
        $result = null;

        foreach ( $this->callbacks as $callback )
        {
            $result = call_user_func_array($callback, func_get_args());
        }

        return $result;
    }
}

?>
