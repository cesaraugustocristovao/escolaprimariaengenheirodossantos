// Alterar o placeholder de acordo com o tipo de documento
document.addEventListener("DOMContentLoaded", function () {
  var tipoDocumentoSelect = document.getElementById("tipo-documento");

  if (tipoDocumentoSelect) {
    tipoDocumentoSelect.addEventListener("change", function (event) {
      const tipo = event.target.value;
      const biInput = document.getElementById("numero_documento");

      if (tipo === "BI") {
        biInput.placeholder =
          "Digite o número do BI (9 dígitos, 2 letras maiúsculas, 3 dígitos)";
      } else if (tipo === "Passaporte") {
        biInput.placeholder =
          "Digite o número do Passaporte (2 letras maiúsculas, 6 dígitos)";
      } else if (tipo === "Cedula") {
        biInput.placeholder =
          "Digite o número da Cedula (8 dígitos, 2 letras maiúsculas, 3 dígitos)";
      } else {
        biInput.placeholder = "Selecione o tipo de documento.";
      }
    });
  }

  // Submissão via AJAX (jQuery) para gerar matrícula e abrir PDF de comprovante
  $("#matricula").on("submit", function (e) {
    e.preventDefault();
    var formElement = this;
    var formData = new FormData(formElement);
    var actionUrl = $(this).attr("action");

    $.ajax({
      type: "POST",
      url: actionUrl,
      data: formData,
      contentType: false,
      processData: false,
      dataType: "json",
      timeout: 10000,
      success: function (response) {
        console.log("✓ Sucesso:", response);
        if (response.success) {
          // Limpar formulário após sucesso
          $(formElement)[0].reset();

          // Mostrar modal de sucesso
          showModal("Sucesso!", response.message, "success", function () {
            // Abrir PDF em nova aba, se disponível
            if (response.pdf_url) {
              console.log("Abrindo PDF:", response.pdf_url);
              window.open(response.pdf_url, "_blank");
            }
            // Redirecionar para a página principal
            window.location.href = "../../index.html";
          });
        } else {
          // Mostrar modal de erro
          var errorMsg = response.message || "Erro ao realizar matrícula.";
          if (response.errors && Array.isArray(response.errors)) {
            errorMsg = response.errors.join("\n");
          }
          showModal("Erro", errorMsg, "error");
        }
      },
      error: function (xhr, status, error) {
        console.error("✗ AJAX Error:", {
          status: status,
          error: error,
          statusCode: xhr.status,
          responseText: xhr.responseText,
        });

        var errorMsg = "Erro ao comunicar com o servidor.";

        // Tentar extrair mensagem JSON
        try {
          if (xhr.responseText) {
            var jsonError = JSON.parse(xhr.responseText);
            if (jsonError.message) {
              errorMsg = jsonError.message;
            } else if (jsonError.errors && Array.isArray(jsonError.errors)) {
              errorMsg = jsonError.errors.join("\n");
            }
          }
        } catch (e) {
          // Se não conseguir parsear, usar status HTTP
          if (xhr.status === 0) {
            errorMsg = "Sem resposta do servidor (verifique a URL).";
          } else if (xhr.status >= 400) {
            errorMsg = "Erro " + xhr.status + ": " + error;
          } else {
            errorMsg = "Resposta inválida do servidor.";
          }
        }

        console.error("Mensagem final:", errorMsg);
        showModal("Erro", errorMsg, "error");
      },
    });
  });

  // Função para exibir modal
  function showModal(title, message, type, callback) {
    var $modal = $("#responseModal");
    var $title = $modal.find(".modal-title");
    var $body = $modal.find(".modal-body");
    var $header = $modal.find(".modal-header");

    // Remove classes de cor anteriores
    $header.removeClass("bg-success bg-danger");

    // Define cores baseado no tipo
    if (type === "success") {
      $header.addClass("bg-success text-white");
      $title.text(title || "Sucesso!").css("color", "white");
    } else {
      $header.addClass("bg-danger text-white");
      $title.text(title || "Erro").css("color", "white");
    }

    $body.text(message);

    // Exibe modal
    var modal = new bootstrap.Modal($modal[0]);
    modal.show();

    // Se houver callback, executa após fechar modal
    if (callback) {
      $modal.one("hidden.bs.modal", callback);
    }
  }
});
