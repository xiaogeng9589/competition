/**
 * 全局下拉菜单混合交互模式（ElSelect / ElDropdown）
 *
 * 规则：
 * 1. 鼠标经过（hover）触发区域时自动展开下拉菜单；移入菜单面板保持展开，移出触发区与面板后自动收起。
 * 2. 点击（click）触发区域时进入「悬停固定（pinned）」模式，移开鼠标也不会收起；
 *    再次点击触发区、选中选项、点击空白处或按 Esc 后关闭。
 */

interface ActiveSelectState {
  wrapper: HTMLElement
  pinned: boolean
}

interface ActiveDropdownState {
  root: HTMLElement
  trigger: HTMLElement
  pinned: boolean
  openedByHoverClick: boolean
}

const HOVER_OPEN_DELAY = 90
const HOVER_CLOSE_DELAY = 200

let installed = false

export function setupHybridDropdowns(): void {
  if (installed || typeof document === 'undefined') return
  installed = true

  let lastPointerType = 'mouse'
  let isSyntheticAction = false

  let activeSelect: ActiveSelectState | null = null
  let hoveredSelectWrapper: HTMLElement | null = null
  let selectOpenTimer: number | null = null
  let selectCloseTimer: number | null = null

  let activeDropdown: ActiveDropdownState | null = null
  let hoveredDropdownRoot: HTMLElement | null = null
  let dropdownOpenTimer: number | null = null
  let dropdownCloseTimer: number | null = null

  const clearSelectOpenTimer = () => {
    if (selectOpenTimer !== null) {
      window.clearTimeout(selectOpenTimer)
      selectOpenTimer = null
    }
  }

  const clearSelectCloseTimer = () => {
    if (selectCloseTimer !== null) {
      window.clearTimeout(selectCloseTimer)
      selectCloseTimer = null
    }
  }

  const clearDropdownOpenTimer = () => {
    if (dropdownOpenTimer !== null) {
      window.clearTimeout(dropdownOpenTimer)
      dropdownOpenTimer = null
    }
  }

  const clearDropdownCloseTimer = () => {
    if (dropdownCloseTimer !== null) {
      window.clearTimeout(dropdownCloseTimer)
      dropdownCloseTimer = null
    }
  }

  const getSelectInput = (wrapper: HTMLElement): HTMLInputElement | null =>
    wrapper.querySelector<HTMLInputElement>('input.el-select__input')

  const isSelectExpanded = (wrapper: HTMLElement): boolean =>
    getSelectInput(wrapper)?.getAttribute('aria-expanded') === 'true'

  const getSelectPopper = (wrapper: HTMLElement): HTMLElement | null => {
    const controlsId = getSelectInput(wrapper)?.getAttribute('aria-controls')
    if (!controlsId) return null
    return document.getElementById(controlsId)?.closest<HTMLElement>('.el-popper') ?? null
  }

  const isPointerInSelect = (wrapper: HTMLElement, target: Element | null): boolean => {
    if (!target) return false
    if (wrapper.contains(target)) return true
    const popper = getSelectPopper(wrapper)
    return popper ? popper.contains(target) : false
  }

  const isEligibleSelect = (wrapper: HTMLElement): boolean => {
    if (!wrapper.isConnected) return false
    if (wrapper.classList.contains('is-disabled')) return false
    if (wrapper.closest('[data-hybrid-dropdown="off"]')) return false
    // 仅针对带下拉箭头的下拉选择框
    return wrapper.querySelector('.el-select__caret') !== null
  }

  const isUserTypingElsewhere = (container: HTMLElement): boolean => {
    const active = document.activeElement
    if (!(active instanceof HTMLElement) || container.contains(active)) return false
    if (active instanceof HTMLTextAreaElement || active.isContentEditable) return true
    if (active instanceof HTMLInputElement) {
      if (active.readOnly || active.disabled) return false
      if (active.classList.contains('el-select__input')) {
        const ownerWrapper = active.closest<HTMLElement>('.el-select__wrapper')
        // 已收起的下拉框输入节点（选完选项或表单内收起保留焦点）不应阻塞其他下拉框
        if (!ownerWrapper || !isSelectExpanded(ownerWrapper)) return false
        // 用户已输入过滤关键字时视为正在输入
        if (active.value.trim().length > 0) return true
        // 仅通过 hover 展开且未固定、未输入内容的可筛选下拉框，允许切换到其他下拉框
        if (activeSelect?.wrapper === ownerWrapper && !activeSelect.pinned) return false
        return true
      }
      const nonTextTypes = new Set([
        'button',
        'submit',
        'reset',
        'checkbox',
        'radio',
        'range',
        'file'
      ])
      return !nonTextTypes.has(active.type)
    }
    return false
  }

  const runSynthetic = (fn: () => void) => {
    isSyntheticAction = true
    try {
      fn()
    } finally {
      isSyntheticAction = false
    }
  }

  const setSelectPinnedAttr = (wrapper: HTMLElement, pinned: boolean) => {
    if (pinned) {
      wrapper.dataset.hybridPinned = 'true'
    } else {
      delete wrapper.dataset.hybridPinned
    }
  }

  const closeSelect = (wrapper: HTMLElement) => {
    clearSelectCloseTimer()
    setSelectPinnedAttr(wrapper, false)
    if (wrapper.isConnected && isSelectExpanded(wrapper)) {
      runSynthetic(() => {
        wrapper.click()
      })
      // 工具栏等非表单必填项场景同步移除焦点外框；表单内避免触发非预期 blur 校验
      if (!wrapper.closest('.el-form-item')) {
        getSelectInput(wrapper)?.blur()
      }
    }
    if (activeSelect?.wrapper === wrapper) {
      activeSelect = null
    }
  }

  const openSelectByHover = (wrapper: HTMLElement) => {
    if (!isEligibleSelect(wrapper) || isUserTypingElsewhere(wrapper)) return
    if (activeSelect && activeSelect.wrapper !== wrapper) {
      if (!activeSelect.pinned) {
        closeSelect(activeSelect.wrapper)
      } else {
        // 已有用户点击固定的下拉菜单时，不抢占焦点
        return
      }
    }
    if (activeDropdown) {
      if (!activeDropdown.pinned) {
        unpinAndCloseDropdown(activeDropdown)
      } else {
        return
      }
    }
    if (isSelectExpanded(wrapper)) {
      if (!activeSelect || activeSelect.wrapper !== wrapper) {
        activeSelect = { wrapper, pinned: false }
      }
      return
    }
    runSynthetic(() => {
      wrapper.click()
    })
    activeSelect = { wrapper, pinned: false }
    setSelectPinnedAttr(wrapper, false)
    // Vue 异步更新 aria-expanded，下一帧核对是否实际展开以及鼠标是否仍在触发区/面板内
    window.requestAnimationFrame(() => {
      if (activeSelect?.wrapper !== wrapper || activeSelect.pinned) return
      if (!isSelectExpanded(wrapper)) {
        setSelectPinnedAttr(wrapper, false)
        activeSelect = null
        return
      }
      const popper = getSelectPopper(wrapper)
      if (!wrapper.matches(':hover') && !popper?.matches(':hover') && selectCloseTimer === null) {
        scheduleSelectClose(wrapper)
      }
    })
  }

  const scheduleSelectClose = (wrapper: HTMLElement) => {
    clearSelectCloseTimer()
    selectCloseTimer = window.setTimeout(() => {
      selectCloseTimer = null
      if (!activeSelect || activeSelect.wrapper !== wrapper || activeSelect.pinned) return
      const popper = getSelectPopper(wrapper)
      if (wrapper.matches(':hover') || popper?.matches(':hover')) return
      closeSelect(wrapper)
    }, HOVER_CLOSE_DELAY)
  }

  // ==================== ElDropdown 支持 ====================

  const getDropdownTrigger = (root: HTMLElement): HTMLElement | null =>
    root.querySelector<HTMLElement>('[aria-controls][aria-expanded], .el-tooltip__trigger')

  const isDropdownExpanded = (trigger: HTMLElement): boolean =>
    trigger.getAttribute('aria-expanded') === 'true'

  const getDropdownPopper = (trigger: HTMLElement): HTMLElement | null => {
    const controlsId = trigger.getAttribute('aria-controls')
    if (!controlsId) return null
    return document.getElementById(controlsId)?.closest<HTMLElement>('.el-popper') ?? null
  }

  const isPointerInDropdown = (state: ActiveDropdownState, target: Element | null): boolean => {
    if (!target) return false
    if (state.root.contains(target)) return true
    const popper = getDropdownPopper(state.trigger)
    return popper ? popper.contains(target) : false
  }

  const isEligibleDropdown = (root: HTMLElement): boolean => {
    if (!root.isConnected) return false
    if (root.classList.contains('is-disabled')) return false
    if (root.closest('[data-hybrid-dropdown="off"]')) return false
    // 跳过 split-button，避免干扰主按钮点击
    if (root.querySelector('.el-dropdown__caret-button')) return false
    return getDropdownTrigger(root) !== null
  }

  const unpinAndCloseDropdown = (state: ActiveDropdownState) => {
    clearDropdownCloseTimer()
    const { trigger, openedByHoverClick } = state
    activeDropdown = null
    if (!trigger.isConnected || !isDropdownExpanded(trigger)) return

    runSynthetic(() => {
      if (openedByHoverClick) {
        trigger.click()
      } else {
        // 原生 hover 触发的 ElDropdown：模拟 mouseleave 收起
        trigger.dispatchEvent(new MouseEvent('mouseleave', { bubbles: false }))
        const popper = getDropdownPopper(trigger)
        popper?.dispatchEvent(new MouseEvent('mouseleave', { bubbles: false }))
      }
    })
  }

  const scheduleDropdownClose = (state: ActiveDropdownState) => {
    clearDropdownCloseTimer()
    dropdownCloseTimer = window.setTimeout(() => {
      dropdownCloseTimer = null
      if (!activeDropdown || activeDropdown.root !== state.root || activeDropdown.pinned) return
      const popper = getDropdownPopper(state.trigger)
      if (state.root.matches(':hover') || popper?.matches(':hover')) return
      if (state.openedByHoverClick && isDropdownExpanded(state.trigger)) {
        unpinAndCloseDropdown(state)
      } else if (!isDropdownExpanded(state.trigger)) {
        activeDropdown = null
      }
    }, HOVER_CLOSE_DELAY)
  }

  // ==================== 全局事件监听 ====================

  document.addEventListener(
    'pointerdown',
    (event) => {
      lastPointerType = event.pointerType || 'mouse'
      const target = event.target instanceof Element ? event.target : null
      if (!target) return

      if (activeSelect) {
        const popper = getSelectPopper(activeSelect.wrapper)
        const insideTrigger = activeSelect.wrapper.contains(target)
        const insidePopper = popper?.contains(target) ?? false
        if (!insideTrigger && !insidePopper) {
          setSelectPinnedAttr(activeSelect.wrapper, false)
          activeSelect = null
          clearSelectCloseTimer()
        }
      }

      if (activeDropdown) {
        const popper = getDropdownPopper(activeDropdown.trigger)
        const insideTrigger = activeDropdown.root.contains(target)
        const insidePopper = popper?.contains(target) ?? false
        if (!insideTrigger && !insidePopper) {
          const prev = activeDropdown
          unpinAndCloseDropdown(prev)
        }
      }
    },
    true
  )

  document.addEventListener(
    'pointermove',
    (event) => {
      lastPointerType = event.pointerType || 'mouse'
      if (lastPointerType === 'touch') return
      const target = event.target instanceof Element ? event.target : null
      if (!target) return

      if (activeSelect && !activeSelect.pinned) {
        if (isPointerInSelect(activeSelect.wrapper, target)) {
          clearSelectCloseTimer()
        } else if (selectCloseTimer === null) {
          scheduleSelectClose(activeSelect.wrapper)
        }
      }

      if (activeDropdown && !activeDropdown.pinned) {
        if (isPointerInDropdown(activeDropdown, target)) {
          clearDropdownCloseTimer()
        } else if (dropdownCloseTimer === null) {
          scheduleDropdownClose(activeDropdown)
        }
      }
    },
    { passive: true }
  )

  // 鼠标进入监听（mouseover 可冒泡，无需逐个组件绑定）
  document.addEventListener('mouseover', (event) => {
    if (lastPointerType === 'touch') return
    const target = event.target instanceof Element ? event.target : null
    if (!target) return

    // 先根据当前指针落点维护已展开未固定菜单的收起定时器（绝不因进入其他下拉框而误清当前菜单的收起定时器）
    if (activeSelect && !activeSelect.pinned) {
      if (isPointerInSelect(activeSelect.wrapper, target)) {
        clearSelectCloseTimer()
      } else if (selectCloseTimer === null) {
        scheduleSelectClose(activeSelect.wrapper)
      }
    }

    if (activeDropdown && !activeDropdown.pinned) {
      if (isPointerInDropdown(activeDropdown, target)) {
        clearDropdownCloseTimer()
      } else if (dropdownCloseTimer === null) {
        scheduleDropdownClose(activeDropdown)
      }
    }

    // 1. 检查是否进入 ElSelect 触发区或其弹出面板
    const wrapper = target.closest<HTMLElement>('.el-select__wrapper')
    if (wrapper && isEligibleSelect(wrapper)) {
      if (hoveredSelectWrapper !== wrapper) {
        hoveredSelectWrapper = wrapper
        clearSelectOpenTimer()
        selectOpenTimer = window.setTimeout(() => {
          selectOpenTimer = null
          if (hoveredSelectWrapper === wrapper && wrapper.matches(':hover')) {
            openSelectByHover(wrapper)
          }
        }, HOVER_OPEN_DELAY)
      }
      return
    }

    if (activeSelect && isPointerInSelect(activeSelect.wrapper, target)) {
      clearSelectCloseTimer()
      return
    }

    // 2. 检查是否进入 ElDropdown 触发区或其弹出面板
    const dropdownRoot = target.closest<HTMLElement>('.el-dropdown')
    if (dropdownRoot && isEligibleDropdown(dropdownRoot)) {
      if (hoveredDropdownRoot !== dropdownRoot) {
        hoveredDropdownRoot = dropdownRoot
        clearDropdownOpenTimer()
        dropdownOpenTimer = window.setTimeout(() => {
          dropdownOpenTimer = null
          if (hoveredDropdownRoot !== dropdownRoot || !dropdownRoot.matches(':hover')) return
          if (
            activeSelect?.pinned ||
            (activeDropdown?.pinned && activeDropdown.root !== dropdownRoot)
          )
            return
          if (activeSelect && !activeSelect.pinned) {
            closeSelect(activeSelect.wrapper)
          }
          if (activeDropdown && activeDropdown.root !== dropdownRoot && !activeDropdown.pinned) {
            unpinAndCloseDropdown(activeDropdown)
          }
          const trigger = getDropdownTrigger(dropdownRoot)
          if (!trigger) return
          if (!isDropdownExpanded(trigger)) {
            // click 模式的 ElDropdown：悬停时主动触发展开
            runSynthetic(() => {
              trigger.click()
            })
            activeDropdown = {
              root: dropdownRoot,
              trigger,
              pinned: false,
              openedByHoverClick: true
            }
            window.requestAnimationFrame(() => {
              if (activeDropdown?.root !== dropdownRoot || activeDropdown.pinned) return
              if (!isDropdownExpanded(trigger)) {
                activeDropdown = null
                return
              }
              const popper = getDropdownPopper(trigger)
              if (
                !dropdownRoot.matches(':hover') &&
                !popper?.matches(':hover') &&
                dropdownCloseTimer === null
              ) {
                scheduleDropdownClose(activeDropdown)
              }
            })
          } else if (!activeDropdown || activeDropdown.root !== dropdownRoot) {
            // 原生 hover 模式的 ElDropdown 已自动展开
            activeDropdown = {
              root: dropdownRoot,
              trigger,
              pinned: false,
              openedByHoverClick: false
            }
          }
        }, HOVER_OPEN_DELAY)
      }
      return
    }

    if (activeDropdown && isPointerInDropdown(activeDropdown, target)) {
      clearDropdownCloseTimer()
    }
  })

  // 鼠标离开监听
  document.addEventListener('mouseout', (event) => {
    if (lastPointerType === 'touch') return
    const target = event.target instanceof Element ? event.target : null
    const related = event.relatedTarget instanceof Element ? event.relatedTarget : null
    if (!target) return

    // 1. ElSelect 离开判定
    const wrapper = target.closest<HTMLElement>('.el-select__wrapper')
    if (wrapper) {
      const movingInsideWrapper = related ? wrapper.contains(related) : false
      if (!movingInsideWrapper) {
        if (hoveredSelectWrapper === wrapper) {
          hoveredSelectWrapper = null
          clearSelectOpenTimer()
        }
        if (activeSelect?.wrapper === wrapper && !activeSelect.pinned) {
          const popper = getSelectPopper(wrapper)
          if (!related || !popper?.contains(related)) {
            scheduleSelectClose(wrapper)
          }
        }
      }
    }

    if (activeSelect && !activeSelect.pinned) {
      const popper = getSelectPopper(activeSelect.wrapper)
      if (popper && popper.contains(target)) {
        const movingInsidePopper = related ? popper.contains(related) : false
        const movingBackToWrapper = related ? activeSelect.wrapper.contains(related) : false
        if (!movingInsidePopper && !movingBackToWrapper) {
          scheduleSelectClose(activeSelect.wrapper)
        }
      }
    }

    // 2. ElDropdown 离开判定
    const dropdownRoot = target.closest<HTMLElement>('.el-dropdown')
    if (dropdownRoot) {
      const movingInsideRoot = related ? dropdownRoot.contains(related) : false
      if (!movingInsideRoot) {
        if (hoveredDropdownRoot === dropdownRoot) {
          hoveredDropdownRoot = null
          clearDropdownOpenTimer()
        }
        if (activeDropdown?.root === dropdownRoot && !activeDropdown.pinned) {
          const popper = getDropdownPopper(activeDropdown.trigger)
          if (!related || !popper?.contains(related)) {
            scheduleDropdownClose(activeDropdown)
          }
        }
      }
    }

    if (activeDropdown && !activeDropdown.pinned) {
      const popper = getDropdownPopper(activeDropdown.trigger)
      if (popper && popper.contains(target)) {
        const movingInsidePopper = related ? popper.contains(related) : false
        const movingBackToRoot = related ? activeDropdown.root.contains(related) : false
        if (!movingInsidePopper && !movingBackToRoot) {
          scheduleDropdownClose(activeDropdown)
        }
      }
    }
  })

  // 阻止已固定（pinned）的原生 hover ElDropdown 因 mouseleave 被 Element Plus 自动关闭
  document.addEventListener(
    'mouseleave',
    (event) => {
      if (isSyntheticAction || !activeDropdown?.pinned) return
      const target = event.target instanceof Element ? event.target : null
      if (!target) return
      const popper = getDropdownPopper(activeDropdown.trigger)
      if (
        activeDropdown.root.contains(target) ||
        target === activeDropdown.trigger ||
        (popper && (target === popper || popper.contains(target)))
      ) {
        event.stopPropagation()
      }
    },
    true
  )

  // 捕获阶段处理点击：将「经过展开」升级为「点击悬停固定」，再次点击则收起
  document.addEventListener(
    'click',
    (event) => {
      if (isSyntheticAction) return
      const target = event.target instanceof Element ? event.target : null
      if (!target) return

      // 1. ElSelect 点击处理
      const wrapper = target.closest<HTMLElement>('.el-select__wrapper')
      if (wrapper && isEligibleSelect(wrapper)) {
        // 点击清空按钮或删除标签按钮时完全放行
        if (target.closest('.el-select__clear, .el-tag__close')) {
          clearSelectOpenTimer()
          clearSelectCloseTimer()
          if (activeSelect?.wrapper === wrapper) {
            setSelectPinnedAttr(wrapper, false)
            activeSelect = null
          }
          return
        }

        clearSelectOpenTimer()
        clearSelectCloseTimer()

        if (
          activeSelect?.wrapper === wrapper &&
          !activeSelect.pinned &&
          isSelectExpanded(wrapper)
        ) {
          // 鼠标经过已展开 -> 点击后固定悬停，不关闭菜单
          event.stopPropagation()
          if (!wrapper.classList.contains('is-filterable')) {
            event.preventDefault()
          } else {
            getSelectInput(wrapper)?.focus()
          }
          activeSelect.pinned = true
          setSelectPinnedAttr(wrapper, true)
          return
        }

        if (activeSelect?.wrapper === wrapper && activeSelect.pinned && isSelectExpanded(wrapper)) {
          // 已固定状态下再次点击 -> 放行给 Element Plus 关闭
          setSelectPinnedAttr(wrapper, false)
          activeSelect = null
          return
        }

        // 尚未展开时的快速点击 -> 放行给 Element Plus 展开并标记为固定悬停
        if (!isSelectExpanded(wrapper)) {
          if (activeSelect && activeSelect.wrapper !== wrapper && !activeSelect.pinned) {
            closeSelect(activeSelect.wrapper)
          }
          if (activeDropdown && !activeDropdown.pinned) {
            unpinAndCloseDropdown(activeDropdown)
          }
          activeSelect = { wrapper, pinned: true }
          setSelectPinnedAttr(wrapper, true)
        }
        return
      }

      // 选中 ElSelect 选项后同步清理状态
      if (activeSelect && target.closest('.el-select-dropdown__item')) {
        const currentWrapper = activeSelect.wrapper
        window.setTimeout(() => {
          if (activeSelect?.wrapper === currentWrapper && !isSelectExpanded(currentWrapper)) {
            setSelectPinnedAttr(currentWrapper, false)
            activeSelect = null
          }
        }, 0)
        return
      }

      // 2. ElDropdown 点击处理
      const dropdownRoot = target.closest<HTMLElement>('.el-dropdown')
      if (dropdownRoot && isEligibleDropdown(dropdownRoot)) {
        const trigger = getDropdownTrigger(dropdownRoot)
        if (!trigger) return
        clearDropdownOpenTimer()
        clearDropdownCloseTimer()

        if (isDropdownExpanded(trigger)) {
          if (activeDropdown?.root === dropdownRoot && activeDropdown.pinned) {
            // 已固定时再次点击 -> 取消固定并收起
            event.stopPropagation()
            event.preventDefault()
            unpinAndCloseDropdown(activeDropdown)
          } else {
            // 鼠标经过已展开 -> 点击转为固定悬停
            event.stopPropagation()
            event.preventDefault()
            activeDropdown = {
              root: dropdownRoot,
              trigger,
              pinned: true,
              openedByHoverClick:
                activeDropdown?.root === dropdownRoot ? activeDropdown.openedByHoverClick : false
            }
          }
          return
        }

        // 尚未展开时点击 -> 放行展开并标记固定
        if (activeSelect && !activeSelect.pinned) {
          closeSelect(activeSelect.wrapper)
        }
        activeDropdown = {
          root: dropdownRoot,
          trigger,
          pinned: true,
          openedByHoverClick: true
        }
        return
      }

      // 点击 ElDropdown 菜单项后自动解除固定
      if (activeDropdown && target.closest('.el-dropdown-menu__item')) {
        activeDropdown = null
      }
    },
    true
  )

  // 可筛选下拉框若通过 hover 展开且用户开始输入搜索词，自动升级为固定态，避免鼠标移偏导致输入中断
  document.addEventListener(
    'input',
    (event) => {
      if (!activeSelect || activeSelect.pinned) return
      const target = event.target
      if (
        target instanceof HTMLInputElement &&
        target.classList.contains('el-select__input') &&
        activeSelect.wrapper.contains(target) &&
        target.value.length > 0
      ) {
        activeSelect.pinned = true
        setSelectPinnedAttr(activeSelect.wrapper, true)
        clearSelectCloseTimer()
      }
    },
    true
  )

  // 鼠标离开浏览器视口或窗口失焦时，收起未固定的 hover 菜单
  document.documentElement.addEventListener('mouseleave', () => {
    hoveredSelectWrapper = null
    hoveredDropdownRoot = null
    clearSelectOpenTimer()
    clearDropdownOpenTimer()
    if (activeSelect && !activeSelect.pinned && selectCloseTimer === null) {
      scheduleSelectClose(activeSelect.wrapper)
    }
    if (activeDropdown && !activeDropdown.pinned && dropdownCloseTimer === null) {
      scheduleDropdownClose(activeDropdown)
    }
  })

  window.addEventListener('blur', () => {
    hoveredSelectWrapper = null
    hoveredDropdownRoot = null
    clearSelectOpenTimer()
    clearDropdownOpenTimer()
    if (activeSelect && !activeSelect.pinned) {
      closeSelect(activeSelect.wrapper)
    }
    if (activeDropdown && !activeDropdown.pinned) {
      unpinAndCloseDropdown(activeDropdown)
    }
  })

  document.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape') return
    if (activeSelect) {
      setSelectPinnedAttr(activeSelect.wrapper, false)
      activeSelect = null
      clearSelectCloseTimer()
    }
    if (activeDropdown) {
      const prev = activeDropdown
      unpinAndCloseDropdown(prev)
    }
  })
}
