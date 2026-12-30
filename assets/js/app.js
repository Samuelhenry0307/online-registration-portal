/* EnrollDesk — jQuery client-side validation & UX */
(function ($) {
  "use strict";

  $(function () {
    function setFieldStatus(id, message) {
      var $field = $("#" + id);
      var $hint = $field.closest(".ed-field").find(".ed-err-hint");
      $field.toggleClass("field-invalid", Boolean(message));
      $hint.text(message || "");
      return !message;
    }

    function setGroupStatus(id, message) {
      var $group = $("#" + id).closest(".ed-field");
      $group.find(".ed-err-hint").text(message || "");
      $group.find("select, input").toggleClass("field-invalid", Boolean(message));
      return !message;
    }

    // Live character counter for address
    $("#address").on("input", function () {
      $("#addressCounter").text($(this).val().length + " / 500 characters");
    }).trigger("input");

    // Step 1 validation
    function checkFullName() {
      var v = $.trim($("#full_name").val());
      if (!v) return setFieldStatus("full_name", "Full name is required.");
      if (!/^[A-Za-z .'-]{2,100}$/.test(v)) return setFieldStatus("full_name", "Only letters, spaces, periods, hyphens, and apostrophes are allowed.");
      return setFieldStatus("full_name", "");
    }
    function checkDob() {
      var d = parseInt($("#dob_day").val(), 10);
      var m = parseInt($("#dob_month").val(), 10);
      var y = parseInt($("#dob_year").val(), 10);
      var date = new Date(y, m - 1, d);
      var valid = d >= 1 && d <= 31 && m >= 1 && m <= 12 && y >= 1950 && y <= new Date().getFullYear()
        && date.getDate() === d && date.getMonth() === m - 1 && date.getFullYear() === y;
      return setGroupStatus("dob_day", valid ? "" : "Select a valid date of birth.");
    }
    function checkGender() {
      var selected = $('input[name="gender"]:checked').val();
      var $group = $("#gender");
      $group.toggleClass("field-invalid", !selected);
      $group.closest(".ed-field").find(".ed-err-hint").text(selected ? "" : "Please select your gender.");
      return Boolean(selected);
    }
    function checkNationality() {
      return setFieldStatus("nationality", $.trim($("#nationality").val()).length >= 2 ? "" : "Nationality is required.");
    }
    function checkEmail() {
      var v = $.trim($("#email").val());
      if (!v) return setFieldStatus("email", "Email address is required.");
      if (!/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v)) return setFieldStatus("email", "Enter a valid email address.");
      return setFieldStatus("email", "");
    }
    function checkPhone() {
      var v = $.trim($("#phone").val());
      if (!/^[0-9+\-\s()]{8,18}$/.test(v)) return setFieldStatus("phone", "Enter a valid phone number.");
      return setFieldStatus("phone", "");
    }
    function checkAddress() {
      var v = $.trim($("#address").val());
      if (v.length < 10 || v.length > 500) return setFieldStatus("address", "Address must be between 10 and 500 characters.");
      return setFieldStatus("address", "");
    }

    $("#full_name").on("blur input", checkFullName);
    $("#dob_day, #dob_month, #dob_year").on("change", checkDob);
    $('input[name="gender"]').on("change", checkGender);
    $("#nationality").on("blur input", checkNationality);
    $("#email").on("blur input", checkEmail);
    $("#phone").on("blur input", checkPhone);
    $("#address").on("blur input", checkAddress);

    if ($("#edPersonalForm").length) {
      $("#edPersonalForm").on("submit", function (e) {
        var checks = [checkFullName(), checkDob(), checkGender(), checkNationality(), checkEmail(), checkPhone(), checkAddress()];
        if (checks.indexOf(false) !== -1) {
          e.preventDefault();
          $(".field-invalid").first().trigger("focus");
        }
      });
    }

    // Step 2 validation
    function checkCourse() { return setFieldStatus("course", $("#course").val() ? "" : "Please select your course."); }
    function checkQualification() { return setFieldStatus("qualification", $.trim($("#qualification").val()).length >= 2 ? "" : "Qualification is required."); }
    function checkInstitution() { return setFieldStatus("institution", $.trim($("#institution").val()).length >= 3 ? "" : "Institution name is required."); }
    function checkPassingYear() {
      var y = parseInt($("#passing_year").val(), 10);
      return setFieldStatus("passing_year", y >= 1980 && y <= new Date().getFullYear() + 5 ? "" : "Enter a valid passing year.");
    }
    function checkCgpa() {
      var v = parseFloat($("#cgpa").val());
      return setFieldStatus("cgpa", isFinite(v) && v >= 0 && v <= 100 ? "" : "Enter a valid CGPA or percentage.");
    }
    function checkSkills() { return setFieldStatus("skills", $.trim($("#skills").val()).length >= 3 ? "" : "List at least one skill."); }
    function checkDeclaration() {
      var ok = $("#declaration").is(":checked");
      $("#declaration").closest(".ed-field").find(".ed-err-hint").text(ok ? "" : "Declaration must be confirmed.");
      return ok;
    }
    var okDocMimes = ["application/pdf", "image/jpeg", "image/png"];
    function checkAttachment() {
      var input = $("#supporting_doc")[0];
      var file = input && input.files && input.files[0];
      var $zone = $("#edDropzone");
      if (!file) {
        if (!$("#edFileName").text().trim()) {
          $zone.closest(".ed-field").find(".ed-err-hint").text("Please upload your marks card / academic document.");
          return false;
        }
        return true;
      }
      if (file.size > 2097152) {
        $zone.closest(".ed-field").find(".ed-err-hint").text("File must be smaller than 2 MB.");
        return false;
      }
      if (okDocMimes.indexOf(file.type) === -1) {
        $zone.closest(".ed-field").find(".ed-err-hint").text("Only PDF, JPG and PNG files are accepted.");
        return false;
      }
      $zone.closest(".ed-field").find(".ed-err-hint").text("");
      return true;
    }

    $("#course").on("change", checkCourse);
    $("#qualification").on("blur input", checkQualification);
    $("#institution").on("blur input", checkInstitution);
    $("#passing_year").on("blur input", checkPassingYear);
    $("#cgpa").on("blur input", checkCgpa);
    $("#skills").on("blur input", checkSkills);
    $("#declaration").on("change", checkDeclaration);
    $("#supporting_doc").on("change", function () {
      var file = this.files && this.files[0];
      $("#edFileName").text(file ? file.name + " (" + Math.ceil(file.size / 1024) + " KB)" : "");
      checkAttachment();
    });

    $("#edDropzone")
      .on("dragover dragenter", function (e) { e.preventDefault(); $(this).addClass("is-dragover"); })
      .on("dragleave drop", function (e) { e.preventDefault(); $(this).removeClass("is-dragover"); })
      .on("drop", function (e) {
        var dt = e.originalEvent.dataTransfer;
        if (dt && dt.files && dt.files.length) {
          $("#supporting_doc")[0].files = dt.files;
          $("#supporting_doc").trigger("change");
        }
      });

    if ($("#edAcademicForm").length) {
      $("#edAcademicForm").on("submit", function (e) {
        var checks = [
          checkCourse(), checkQualification(), checkInstitution(), checkPassingYear(),
          checkCgpa(), checkSkills(), checkAttachment(), checkDeclaration()
        ];
        if (checks.indexOf(false) !== -1) {
          e.preventDefault();
          $(".field-invalid, .ed-dropzone").first().trigger("focus");
        }
      });
    }

    // Step 3 print button
    $("#edPrintBtn").on("click", function () { window.print(); });
  });
})(jQuery);
