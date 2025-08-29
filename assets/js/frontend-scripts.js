/**
 * Frontend JavaScript for AI Writing Tools Plugin
 */

;(($) => {
  const awtFrontend = window.awtFrontend // Declare the awtFrontend variable

  class AIWritingToolsFrontend {
    constructor() {
      this.currentTool = null
      this.isProcessing = false
      this.init()
    }

    init() {
      this.bindEvents()
      this.initSearch()
      this.initCategoryFilter()
    }

    bindEvents() {
      // Tool card clicks
      $(document).on("click", ".awt-tool-card", this.handleToolClick.bind(this))

      // Tool form submission
      $(document).on("submit", ".awt-tool-form", this.handleToolSubmit.bind(this))

      // Copy result button
      $(document).on("click", ".awt-copy-button", this.copyResult.bind(this))

      // Back to tools button
      $(document).on("click", ".awt-back-button", this.backToTools.bind(this))
    }

    initSearch() {
      const $searchInput = $(".awt-search-input")
      let searchTimeout

      $searchInput.on("input", (e) => {
        clearTimeout(searchTimeout)
        searchTimeout = setTimeout(() => {
          this.filterTools(e.target.value)
        }, 300)
      })
    }

    initCategoryFilter() {
      $(".awt-category-btn").on("click", (e) => {
        const $btn = $(e.target)
        const category = $btn.data("category")

        $(".awt-category-btn").removeClass("active")
        $btn.addClass("active")

        this.filterByCategory(category)
      })
    }

    handleToolClick(e) {
      if (this.isProcessing) return

      const $card = $(e.currentTarget)
      const toolSlug = $card.data("tool")

      if (toolSlug) {
        this.loadTool(toolSlug)
      }
    }

    loadTool(toolSlug) {
      this.showLoading()

      $.ajax({
        url: awtFrontend.ajaxUrl,
        type: "POST",
        data: {
          action: "awt_load_tool",
          nonce: awtFrontend.nonce,
          tool: toolSlug,
        },
        success: (response) => {
          if (response.success) {
            this.displayTool(response.data)
            this.currentTool = toolSlug
          } else {
            this.showError(response.data.message || "Error loading tool")
          }
        },
        error: () => {
          this.showError("Network error occurred")
        },
        complete: () => {
          this.hideLoading()
        },
      })
    }

    handleToolSubmit(e) {
      e.preventDefault()

      if (this.isProcessing) return

      const $form = $(e.target)
      const formData = new FormData($form[0])
      formData.append("action", "awt_process_tool")
      formData.append("nonce", awtFrontend.nonce)
      formData.append("tool", this.currentTool)

      this.isProcessing = true
      this.showProcessing()

      $.ajax({
        url: awtFrontend.ajaxUrl,
        type: "POST",
        data: formData,
        processData: false,
        contentType: false,
        success: (response) => {
          if (response.success) {
            this.displayResult(response.data)
          } else {
            this.showError(response.data.message || "Error processing request")
          }
        },
        error: () => {
          this.showError("Network error occurred")
        },
        complete: () => {
          this.isProcessing = false
          this.hideProcessing()
        },
      })
    }

    displayTool(toolData) {
      const $container = $(".ai-writing-tools-frontend")

      $container.html(`
                <div class="awt-tool-interface">
                    <div class="awt-tool-header">
                        <button class="awt-back-button awt-button-secondary">← Back to Tools</button>
                        <h1>${toolData.name}</h1>
                        <p>${toolData.description}</p>
                    </div>
                    
                    <form class="awt-tool-form">
                        ${toolData.form_html}
                        <button type="submit" class="awt-button">
                            Generate Content
                        </button>
                    </form>
                    
                    <div class="awt-result-container" style="display: none;">
                        <div style="position: relative;">
                            <button class="awt-copy-button" title="Copy to clipboard">
                                📋
                            </button>
                            <div class="awt-result-content"></div>
                        </div>
                    </div>
                </div>
            `)
    }

    displayResult(result) {
      const $resultContainer = $(".awt-result-container")
      const $resultContent = $(".awt-result-content")

      $resultContent.text(result.output)
      $resultContainer.show()

      // Scroll to result
      $resultContainer[0].scrollIntoView({ behavior: "smooth" })
    }

    copyResult() {
      const resultText = $(".awt-result-content").text()

      if (navigator.clipboard) {
        navigator.clipboard.writeText(resultText).then(() => {
          this.showNotice("Copied to clipboard!", "success")
        })
      } else {
        // Fallback for older browsers
        const textArea = document.createElement("textarea")
        textArea.value = resultText
        document.body.appendChild(textArea)
        textArea.select()
        document.execCommand("copy")
        document.body.removeChild(textArea)
        this.showNotice("Copied to clipboard!", "success")
      }
    }

    backToTools() {
      location.reload() // Simple approach - could be enhanced with SPA-like navigation
    }

    filterTools(searchTerm) {
      const $tools = $(".awt-tool-card")

      if (!searchTerm) {
        $tools.show()
        return
      }

      $tools.each(function () {
        const $tool = $(this)
        const title = $tool.find("h3").text().toLowerCase()
        const description = $tool.find("p").text().toLowerCase()
        const searchLower = searchTerm.toLowerCase()

        if (title.includes(searchLower) || description.includes(searchLower)) {
          $tool.show()
        } else {
          $tool.hide()
        }
      })

      this.updateNoResultsMessage()
    }

    filterByCategory(category) {
      const $tools = $(".awt-tool-card")

      if (category === "all") {
        $tools.show()
      } else {
        $tools.each(function () {
          const $tool = $(this)
          const toolCategory = $tool.data("category")

          if (toolCategory === category) {
            $tool.show()
          } else {
            $tool.hide()
          }
        })
      }

      this.updateNoResultsMessage()
    }

    updateNoResultsMessage() {
      const visibleTools = $(".awt-tool-card:visible").length
      const $noResults = $(".awt-no-results")

      if (visibleTools === 0) {
        if ($noResults.length === 0) {
          $(".awt-tools-grid").after(`
                        <div class="awt-no-results">
                            <h3>No tools found</h3>
                            <p>Try adjusting your search or category filter.</p>
                        </div>
                    `)
        }
      } else {
        $noResults.remove()
      }
    }

    showLoading() {
      $(".ai-writing-tools-frontend").append(`
                <div class="awt-loading-overlay">
                    <div class="awt-loading"></div>
                </div>
            `)
    }

    hideLoading() {
      $(".awt-loading-overlay").remove()
    }

    showProcessing() {
      const $submitBtn = $('.awt-tool-form button[type="submit"]')
      $submitBtn.prop("disabled", true).html('<span class="awt-loading"></span> Generating...')
    }

    hideProcessing() {
      const $submitBtn = $('.awt-tool-form button[type="submit"]')
      $submitBtn.prop("disabled", false).text("Generate Content")
    }

    showError(message) {
      this.showNotice(message, "error")
    }

    showNotice(message, type = "info") {
      const $notice = $(`
                <div class="awt-alert awt-alert-${type}" style="position: fixed; top: 20px; right: 20px; z-index: 9999;">
                    ${message}
                </div>
            `)

      $("body").append($notice)

      setTimeout(() => {
        $notice.fadeOut(() => $notice.remove())
      }, 3000)
    }
  }

  // Initialize when document is ready
  $(document).ready(() => {
    new AIWritingToolsFrontend()
  })
})(window.jQuery) // Use window.jQuery to ensure jQuery is declared
