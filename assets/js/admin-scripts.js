/**
 * Admin JavaScript for AI Writing Tools Plugin
 */
;(($) => {
  const awtAdmin = window.awtAdmin // Declare awtAdmin variable
  const jQuery = window.jQuery // Declare jQuery variable

  class AIWritingToolsAdmin {
    constructor() {
      this.init()
    }

    init() {
      this.bindEvents()
      this.initCharts()
    }

    bindEvents() {
      // Settings form submission
      $(document).on("submit", "#awt-settings-form", this.handleSettingsSubmit.bind(this))

      // Test API connection
      $(document).on("click", "#awt-test-api", this.testAPIConnection.bind(this))

      // Tool management
      $(document).on("click", ".awt-toggle-tool", this.toggleTool.bind(this))

      // Usage stats refresh
      $(document).on("click", "#awt-refresh-stats", this.refreshStats.bind(this))
    }

    handleSettingsSubmit(e) {
      e.preventDefault()

      const $form = $(e.target)
      const $submitBtn = $form.find('button[type="submit"]')
      const originalText = $submitBtn.text()

      $submitBtn.prop("disabled", true).html('<span class="awt-loading"></span> Saving...')

      $.ajax({
        url: awtAdmin.ajaxUrl,
        type: "POST",
        data: {
          action: "awt_save_settings",
          nonce: awtAdmin.nonce,
          settings: $form.serialize(),
        },
        success: (response) => {
          if (response.success) {
            this.showNotice("Settings saved successfully!", "success")
          } else {
            this.showNotice(response.data.message || "Error saving settings", "error")
          }
        },
        error: () => {
          this.showNotice("Network error occurred", "error")
        },
        complete: () => {
          $submitBtn.prop("disabled", false).text(originalText)
        },
      })
    }

    testAPIConnection() {
      const $btn = $("#awt-test-api")
      const originalText = $btn.text()

      $btn.prop("disabled", true).html('<span class="awt-loading"></span> Testing...')

      $.ajax({
        url: awtAdmin.ajaxUrl,
        type: "POST",
        data: {
          action: "awt_test_api",
          nonce: awtAdmin.nonce,
          api_key: $("#awt_api_key").val(),
        },
        success: (response) => {
          if (response.success) {
            this.showNotice("API connection successful!", "success")
          } else {
            this.showNotice(response.data.message || "API connection failed", "error")
          }
        },
        error: () => {
          this.showNotice("Network error occurred", "error")
        },
        complete: () => {
          $btn.prop("disabled", false).text(originalText)
        },
      })
    }

    toggleTool(e) {
      const $toggle = $(e.target)
      const toolName = $toggle.data("tool")
      const isEnabled = $toggle.is(":checked")

      $.ajax({
        url: awtAdmin.ajaxUrl,
        type: "POST",
        data: {
          action: "awt_toggle_tool",
          nonce: awtAdmin.nonce,
          tool: toolName,
          enabled: isEnabled,
        },
        success: (response) => {
          if (response.success) {
            this.showNotice(`Tool ${isEnabled ? "enabled" : "disabled"} successfully!`, "success")
          } else {
            $toggle.prop("checked", !isEnabled)
            this.showNotice(response.data.message || "Error updating tool status", "error")
          }
        },
        error: () => {
          $toggle.prop("checked", !isEnabled)
          this.showNotice("Network error occurred", "error")
        },
      })
    }

    refreshStats() {
      const $btn = $("#awt-refresh-stats")
      const originalText = $btn.text()

      $btn.prop("disabled", true).html('<span class="awt-loading"></span> Refreshing...')

      $.ajax({
        url: awtAdmin.ajaxUrl,
        type: "POST",
        data: {
          action: "awt_refresh_stats",
          nonce: awtAdmin.nonce,
        },
        success: (response) => {
          if (response.success) {
            this.updateStatsDisplay(response.data)
            this.showNotice("Stats refreshed successfully!", "success")
          } else {
            this.showNotice(response.data.message || "Error refreshing stats", "error")
          }
        },
        error: () => {
          this.showNotice("Network error occurred", "error")
        },
        complete: () => {
          $btn.prop("disabled", false).text(originalText)
        },
      })
    }

    updateStatsDisplay(stats) {
      $(".awt-stat-number").each(function () {
        const $stat = $(this)
        const statType = $stat.data("stat")
        if (stats[statType] !== undefined) {
          $stat.text(stats[statType])
        }
      })
    }

    initCharts() {
      // Initialize usage charts if Chart.js is available
      if (typeof Chart !== "undefined" && $("#awt-usage-chart").length) {
        this.createUsageChart()
      }
    }

    createUsageChart() {
      const ctx = document.getElementById("awt-usage-chart").getContext("2d")

      new Chart(ctx, {
        type: "doughnut",
        data: {
          labels: awtAdmin.chartData.labels,
          datasets: [
            {
              data: awtAdmin.chartData.data,
              backgroundColor: ["#6366f1", "#8b5cf6", "#06b6d4", "#10b981", "#f59e0b", "#ef4444"],
            },
          ],
        },
        options: {
          responsive: true,
          plugins: {
            legend: {
              position: "bottom",
            },
          },
        },
      })
    }

    showNotice(message, type = "info") {
      const $notice = $(`
                <div class="awt-alert awt-alert-${type}">
                    ${message}
                </div>
            `)

      $(".ai-writing-tools-admin").prepend($notice)

      setTimeout(() => {
        $notice.fadeOut(() => $notice.remove())
      }, 5000)
    }
  }

  // Initialize when document is ready
  $(document).ready(() => {
    new AIWritingToolsAdmin()
  })
})(window.jQuery) // Use window.jQuery to ensure jQuery is available
