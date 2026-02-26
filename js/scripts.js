$(document).ready(function () {
  $("a").on("click", function (event) {
    var hash = this.hash;

    if (hash === "#") {
      event.preventDefault();

      $("html, body").animate(
        {
          scrollTop: 0,
        },
        800,
      );
    } else if (this.hash !== "") {
      $("html, body").animate(
        {
          scrollTop: $(hash).offset().top,
        },
        800,
        function () {
          window.location.hash = hash;
        },
      );
    }
  });

  // Toggle menu on small screens
  $("#menu-toggle").on("click", function () {
    var $nav = $(".nav-links");
    if ($nav.hasClass("d-none")) {
      $nav.removeClass("d-none").addClass("d-flex flex-column");
    } else {
      $nav.addClass("d-none").removeClass("d-flex flex-column");
    }
  });

  // AJAX para formulário de matrícula
  $('form[action*="matricular.php"]').on("submit", function (e) {
    e.preventDefault();
    var formElement = this;
    var formData = new FormData(formElement);

    $.ajax({
      type: "POST",
      url: $(this).attr("action"),
      data: formData,
      contentType: false,
      processData: false,
      dataType: "json",
      success: function (response) {
        if (response.success) {
          showModal("Sucesso", response.message, "success", function () {
            // Redireciona para a página principal (index.html)
            window.location.href = "./index.html";
          });
        } else {
          var errorMsg = response.message || "Erro ao processar matrícula.";
          showModal("Erro", errorMsg, "error");
        }
      },
      error: function (xhr) {
        var errorMsg = "Erro ao conectar ao servidor.";
        if (xhr.responseJSON && xhr.responseJSON.message) {
          errorMsg = xhr.responseJSON.message;
        }
        showModal("Erro", errorMsg, "error");
      },
    });
  });

  // AJAX para formulário de mensagem
  $('form[action*="php/mensagem.php"]').on("submit", function (e) {
    e.preventDefault();
    var formElement = this;
    var formData = new FormData(formElement);

    $.ajax({
      type: "POST",
      url: $(this).attr("action"),
      data: formData,
      contentType: false,
      processData: false,
      dataType: "json",
      success: function (response) {
        if (response.success) {
          // Limpar formulário após sucesso
          $(formElement)[0].reset();
          showModal("Sucesso", response.message, "success", function () {
            // Redireciona para a seção de contacto (página atual)
            window.location.href = "#contact";
          });
        } else {
          var errorMsg = response.message || "Erro ao enviar mensagem.";
          showModal("Erro", errorMsg, "error");
        }
      },
      error: function (xhr) {
        var errorMsg = "Erro ao conectar o servidor.";
        if (xhr.responseJSON && xhr.responseJSON.message) {
          errorMsg = xhr.responseJSON.message;
        }
        showModal("Erro", errorMsg, "error");
      },
    });
  });

  // Função para exibir modal com mensagem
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
      $title.text("Sucesso!").css("color", "white");
    } else {
      $header.addClass("bg-danger text-white");
      $title.text("Erro").css("color", "white");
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
