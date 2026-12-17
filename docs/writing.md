# Writing for Webspark Toolkit

Write as if a coworker asked how to do something and you have a few
minutes to walk them through it. Start with the task they came to finish.

## Choose where to put the answer

| Reader's question | Where to answer it |
| --- | --- |
| What did you build and why? | [Project README](../README.md) |
| Can I use this on my site? | The package README |
| How do I run the local site? | [Sandbox guide](../sandbox/) |
| How do I test or change the code? | A developer guide inside the package |

Keep the instructions someone needs after downloading a package inside
that package. Link to the instructions from the project README.

## Explain what the feature does first

Start with what someone can do and the result they should expect.
For example, write “You can edit each copy without changing the original.”
Save details about how Drupal stores the copies for the developer guide.

Use the words people see on screen. If readers call something a component
and Drupal calls it a block, explain the connection once. Then use the
button labels **Copy block** and **Paste block** in the steps.

## Use your own voice

Use **I** when explaining a decision you made. Use **you** for something
the reader can do. Start a step with the action when the subject is clear.

For example, here's how I'd explain the clipboard to an editor.

> I wanted to reuse the design of a block across several pages and still
> be able to change the content on each page.

Then show the result the editor can check.

> Paste a Quote block on another page and change the attribution. The
> original page should still show the first attribution.

Keep technical names when they help someone find a setting or understand
an error. Explain unfamiliar terms the first time you use them. An editor
needs to know where to find the pencil menu. A developer fixing that menu
may also need to know that Drupal calls these actions contextual links.

## Organize a package README

Start with the package name and a short explanation of what it does.
Put the most common task near the top. Use the sections that fit the project.

- **Requirements** covers supported versions, dependencies and permissions.
- **Installation** says where the files go and how to enable the package.
- **Configuration** covers settings someone needs to change. Skip it when
  the defaults work.
- **Using the package** walks through a real example and its expected result.
- **Troubleshooting** uses symptoms as headings so readers can find a fix.
- **Development** links to tests, implementation notes and known limits.

For a theme, explain which base theme it needs and how to preview it.
For a distribution, explain what setup installs and what happens to an
existing database. Put warnings before the step that changes data.

## Check the page before committing

- Use one page title and nest headings in order. Use sentence case.
- Number steps that have to happen in order. Use bullets for choices.
- Match button labels exactly and put them in **bold**.
- Use backticks for filenames and commands. Put commands readers can copy
  in fenced code blocks and say where to run them.
- Give links descriptive names. Check relative links in GitHub's preview
  and in the exported package.
- Explain meaningful screenshots in the text and give them useful alt text.
- Verify the steps on a development site. Label planned features clearly.

## References

- [GitHub's guide to READMEs](https://docs.github.com/en/repositories/managing-your-repositorys-settings-and-features/customizing-your-repository/about-readmes)
- [Drupal's README template](https://www.drupal.org/docs/develop/managing-a-drupalorg-theme-module-or-distribution-project/documenting-your-project/readmemd-template)
- [Google's guidance on voice and tone](https://developers.google.com/style/tone)
- [W3C's tips for accessible writing](https://www.w3.org/WAI/tips/writing/)
