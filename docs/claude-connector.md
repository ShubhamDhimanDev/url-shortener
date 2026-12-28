# Claude connector

Claude can do what a super admin can do in the panel, through an MCP server at `https://url.insanedev.in/mcp`.

## Connect

1. In Claude, open [the connector settings](https://claude.ai/customize/connectors) and add a custom connector with the address `https://url.insanedev.in/mcp`. Leave the client ID and secret empty. If Claude asks how to connect, choose **Sign in now** and **Register automatically**.
2. Press **Connect**, sign in to this site as a super admin and press **Connect** on the page that opens.

In Claude Code: `claude mcp add --transport http url-shortener https://url.insanedev.in/mcp`, then `/mcp` to sign in.

## Cut it off

**Super admin > Claude** lists every connection with a Disconnect button, and every change that Claude made in the last 90 days. **Super admin > Activity** shows them between everyone else's actions. A connection also ends when its super admin changes their password, loses the role or is deactivated, and after 30 days without use.

## What it cannot do

- Sign in as a customer. That needs a browser, so Claude gives the link to the customer's page in the panel instead.
- See passwords and keys in the settings. It can replace them.
- Deactivate the account it is connected with, or take the super admin role from it.

## How it works

- `routes/ai.php` registers the server and the OAuth addresses (laravel/mcp and laravel/passport). `config/mcp.php` lists where a sign-in may be sent: only to Claude, or to a program on the super admin's own computer.
- `app/Mcp/Tools` has one class per tool. The tools and the panel share their rules and actions, so a change to one counts for both. After adding something to the panel, add a tool and list it in `app/Mcp/Servers/SuperAdminServer.php`.
- The first deploy creates the signing keys `oauth-private.key` and `oauth-public.key` in `private/shared/storage`. Deleting them disconnects Claude.
