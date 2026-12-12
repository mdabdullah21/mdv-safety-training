/**
 * Pre-Recorded Course Video Player: Automatic Progression & Automatic Quiz Unlock (XSS-safe DOM)
 */
(function () {
  document.querySelectorAll('.mdv-player-shell').forEach(function (shell) {
    var courseId = Number(shell.getAttribute('data-course-id'));
    var lessons = JSON.parse(shell.getAttribute('data-lessons') || '[]');
    var quiz = JSON.parse(shell.getAttribute('data-quiz') || '[]');
    var completed = JSON.parse(shell.getAttribute('data-completed') || '[]');
    var activeIndex = 0;

    var video = shell.querySelector('#mdv-lesson-video');
    var titleEl = shell.querySelector('#mdv-active-lesson-title');
    var progressLabel = shell.querySelector('#mdv-progress-label');
    var progressBar = shell.querySelector('#mdv-progress-bar');
    var completeBtn = shell.querySelector('#mdv-mark-complete-btn');
    var quizPanel = shell.querySelector('#mdv-quiz-panel');
    var quizQuestions = shell.querySelector('#mdv-quiz-questions');
    var submitQuizBtn = shell.querySelector('#mdv-submit-quiz-btn');
    var quizResult = shell.querySelector('#mdv-quiz-result');

    function renderQuiz() {
      if (!quizQuestions || quizQuestions.children.length > 0) return;
      quiz.forEach(function (q, qIdx) {
        var card = document.createElement('div');
        card.style.marginBottom = '14px';
        var p = document.createElement('p');
        p.style.fontWeight = '600';
        p.style.marginBottom = '6px';
        p.textContent = (qIdx + 1) + '. ' + q.question;
        card.appendChild(p);
        (q.options || []).forEach(function (opt, oIdx) {
          var label = document.createElement('label');
          label.style.display = 'flex';
          label.style.alignItems = 'center';
          label.style.gap = '8px';
          label.style.fontSize = '14px';
          label.style.marginBottom = '4px';
          label.style.cursor = 'pointer';

          var radio = document.createElement('input');
          radio.type = 'radio';
          radio.name = 'mdv_q_' + qIdx;
          radio.value = String(oIdx);

          label.appendChild(radio);
          label.appendChild(document.createTextNode(String(opt)));
          card.appendChild(label);
        });
        quizQuestions.appendChild(card);
      });
    }

    var noticeEl = document.createElement('p');
    noticeEl.style.fontSize = '0.82rem';
    noticeEl.style.color = '#b45309';
    noticeEl.style.margin = '0.5rem 0 0';
    noticeEl.hidden = true;
    if (completeBtn && completeBtn.parentNode) completeBtn.parentNode.parentNode.appendChild(noticeEl);

    function showNotice(msg) {
      noticeEl.textContent = msg || '';
      noticeEl.hidden = !msg;
    }

    function postProgress(lessonId, event) {
      return fetch(window.MDV_CONFIG.restUrl + 'progress', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': window.MDV_CONFIG.nonce },
        body: JSON.stringify({ course_id: courseId, lesson_id: lessonId, event: event })
      }).then(function (r) { return r.json().then(function (d) { return { ok: r.ok, data: d }; }); });
    }

    var startedLessons = {};
    function markLessonStarted(lessonId) {
      if (!lessonId || startedLessons[lessonId]) return;
      startedLessons[lessonId] = true;
      postProgress(lessonId, 'start').catch(function () {});
    }

    async function markLessonDone(lessonId) {
      if (!lessonId) return;
      markLessonStarted(lessonId);
      var res = await postProgress(lessonId, 'complete');
      var data = res.data || {};
      if (!res.ok || data.error) {
        showNotice(data.error || 'Unable to save progress.');
        return;
      }
      showNotice('');
      completed = Array.isArray(data.completed_lessons) ? data.completed_lessons : completed;
      var pct = typeof data.progress_percent === 'number' ? data.progress_percent : 0;
      progressLabel.textContent = pct + '% Completed';
      progressBar.style.width = pct + '%';

      shell.querySelectorAll('.mdv-lesson-item').forEach(function (btn) {
        if (completed.indexOf(btn.getAttribute('data-lesson-id')) !== -1) {
          btn.classList.add('is-done');
        }
      });

      if (pct >= 100) {
        quizPanel.style.display = 'block';
        renderQuiz();
      }
    }

    shell.querySelectorAll('.mdv-lesson-item').forEach(function (btn) {
      btn.addEventListener('click', function () {
        activeIndex = Number(btn.getAttribute('data-index'));
        var lesson = lessons[activeIndex];
        if (!lesson) return;
        shell.querySelectorAll('.mdv-lesson-item').forEach(function (b) { b.classList.remove('is-active'); });
        btn.classList.add('is-active');
        titleEl.textContent = lesson.title;
        showNotice('');
        if (video && lesson.videoUrl) {
          video.src = lesson.videoUrl;
          video.play().catch(function () {});
        }
      });
    });

    if (video) {
      video.addEventListener('play', function () {
        if (lessons[activeIndex]) markLessonStarted(lessons[activeIndex].id);
      });
      video.addEventListener('ended', function () {
        if (lessons[activeIndex]) markLessonDone(lessons[activeIndex].id);
      });
    }

    if (completeBtn) {
      completeBtn.addEventListener('click', function () {
        if (lessons[activeIndex]) markLessonDone(lessons[activeIndex].id);
      });
    }

    if (submitQuizBtn) {
      submitQuizBtn.addEventListener('click', async function () {
        var answers = {};
        quiz.forEach(function (_, idx) {
          var checked = shell.querySelector('input[name="mdv_q_' + idx + '"]:checked');
          if (checked) answers[idx] = Number(checked.value);
        });
        var res = await fetch(window.MDV_CONFIG.restUrl + 'quiz/submit', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': window.MDV_CONFIG.nonce },
          body: JSON.stringify({ course_id: courseId, answers: answers })
        });
        var data = await res.json();
        quizResult.textContent = '';
        var p = document.createElement('p');
        if (!res.ok || data.error) {
          p.style.color = '#dc2626';
          p.style.fontWeight = '600';
          p.textContent = data.error || 'Unable to submit quiz.';
        } else if (data.passed) {
          p.style.color = '#059669';
          p.style.fontWeight = '700';
          p.textContent = 'Passed (' + data.score + '%) — Certificate: ' + data.certificate_code;
        } else {
          p.style.color = '#dc2626';
          p.style.fontWeight = '600';
          p.textContent = 'Score: ' + data.score + '% — Minimum 70% required. Review the modules and retry.';
        }
        quizResult.appendChild(p);
      });
    }

    if (completed.length >= lessons.length && lessons.length > 0) {
      renderQuiz();
    }
  });
})();
