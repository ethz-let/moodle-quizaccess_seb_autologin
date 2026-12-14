<!--
SEB auto-login (quizaccess_seb_autologin), student guide.
Copyright 2024 ETH Zurich. Author: Nexterday (https://github.com/Nexterday). GNU GPL v3 or later.
-->

# Starting an exam in Safe Exam Browser

This page shows what students see in both launch modes and what to do when something goes wrong. The diagrams render on GitHub and in any Markdown viewer with Mermaid support.

## From the quiz page in Moodle (mode 1)

```mermaid
flowchart TD
    A([Open the quiz in your normal browser]) --> B{Signed in to Moodle?}
    B -- No --> C[Sign in with your usual method:<br/>Entra ID, Windows Hello, passkey, app]
    C --> D
    B -- Yes --> D[Click &quot;Launch Safe Exam Browser&quot;]
    D --> E[The button shows &quot;Starting Safe Exam Browser...&quot;<br/>and is locked for a few seconds]
    E --> F{Did SEB open?}
    F -- Yes --> G[SEB signs you in automatically]
    G --> H[SEB loads the exam settings]
    H --> I([Quiz opens, ready to start])
    F -- "No, or SEB closed or crashed" --> J[Wait until the button shows<br/>&quot;Launch Safe Exam Browser again&quot;]
    J --> K[Click it. A new sign-in link is made<br/>for every click, no page reload needed]
    K --> F
    G -. "Link used or expired" .-> L[SEB shows &quot;Automatic sign-in did not work&quot;]
    L --> M{What now?}
    M -- Recommended --> N[Close SEB, click the button again<br/>on the quiz page]
    N --> F
    M -- Alternative --> O[Click &quot;Sign in manually&quot;<br/>and sign in inside SEB]
    O --> I
```

## From the exam portal (mode 2)

```mermaid
flowchart TD
    A([Open the exam portal in your normal browser]) --> B[Sign in to the portal]
    B --> C[Choose your exam and click its start button]
    C --> D{Did SEB open?}
    D -- Yes --> E[SEB signs you in to Moodle automatically]
    E --> F([Quiz opens, ready to start])
    D -- "No, or SEB closed or crashed" --> G[Go back to the portal and click<br/>the start button again]
    G --> D
    C -. "Portal shows an error" .-> H[Read the message. Usually you are not<br/>enrolled, or the exam is not open yet.<br/>Contact the exam team.]
    E -. "Link used or expired" .-> I[SEB shows &quot;Automatic sign-in did not work&quot;]
    I --> J[Close SEB and click the start button<br/>in the portal again, or click &quot;Sign in manually&quot;]
    J --> D
```

## Good to know

- Every click on the launch button creates a new, single-use sign-in link that is valid for about a minute. Clicking again is always safe and earlier links that SEB has not used yet keep working.
- The button is locked for a few seconds after a click so that SEB is not started twice. It then turns into "Launch Safe Exam Browser again".
- If the quiz page was open for a long time, the first click may only reload it. Click the button once more.
- Your exam attempt is not affected by a failed launch. Answers you have already saved stay saved.
